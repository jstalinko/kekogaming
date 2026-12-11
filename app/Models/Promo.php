<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Promo extends Model
{
    use HasFactory;

    public const TYPE_PERCENT = 'percent';
    public const TYPE_NOMINAL = 'nominal';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'code',
        'type',
        'value',
        'quota',
        'used',
        'status',
        'description',
    ];

    protected $casts = [
        'value' => 'integer',
        'quota' => 'integer',
        'used' => 'integer',
    ];

    /**
     * Normalize and look up a promo by code (case-insensitive).
     */
    public static function findByCode(?string $code): ?self
    {
        $normalized = strtoupper(trim((string) $code));
        if ($normalized === '') {
            return null;
        }

        return self::whereRaw('UPPER(code) = ?', [$normalized])->first();
    }

    /**
     * Remaining quota available for redemption.
     */
    public function remainingQuota(): int
    {
        return max(0, (int) $this->quota - (int) $this->used);
    }

    /**
     * Check whether the voucher is currently active and has remaining quota.
     */
    public function isUsable(): bool
    {
        return $this->unavailableReason() === null;
    }

    /**
     * Human-readable reason if voucher cannot be redeemed, or null when usable.
     */
    public function unavailableReason(): ?string
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return 'Kode voucher sedang tidak aktif.';
        }

        if ((int) $this->value <= 0) {
            return 'Nilai diskon voucher tidak valid.';
        }

        if ($this->remainingQuota() <= 0) {
            return 'Kuota kode voucher sudah habis.';
        }

        return null;
    }

    /**
     * Deterministic integer discount calculation in IDR.
     * Uses integer division for percentage so PHP and JS Math.floor match exactly.
     */
    public function calculateDiscount(int $originalPrice): int
    {
        if ($originalPrice <= 0 || (int) $this->value <= 0) {
            return 0;
        }

        if ($this->type === self::TYPE_PERCENT) {
            $percent = min(100, max(0, (int) $this->value));
            $raw = intdiv($originalPrice * $percent, 100);
        } else {
            $raw = max(0, (int) $this->value);
        }

        return max(0, min($raw, $originalPrice));
    }

    /**
     * Validate and compute exact pricing breakdown for a given item base price.
     *
     * @return array<string, mixed>
     */
    public function evaluateForAmount(int $originalPrice): array
    {
        $reason = $this->unavailableReason();
        if ($reason !== null) {
            return [
                'valid' => false,
                'message' => $reason,
            ];
        }

        if ($originalPrice <= 0) {
            return [
                'valid' => false,
                'message' => 'Harga item tidak valid.',
            ];
        }

        $discount = $this->calculateDiscount($originalPrice);
        if ($discount <= 0) {
            return [
                'valid' => false,
                'message' => 'Voucher tidak memberikan potongan untuk item ini.',
            ];
        }

        $finalPrice = $originalPrice - $discount;
        if ($finalPrice <= 0) {
            return [
                'valid' => false,
                'message' => 'Nominal diskon voucher melebihi atau sama dengan harga item. Pilih item dengan harga lebih tinggi.',
            ];
        }

        return [
            'valid' => true,
            'promo_id' => (int) $this->id,
            'code' => $this->code,
            'type' => $this->type,
            'value' => (int) $this->value,
            'description' => (string) $this->description,
            'remaining_quota' => $this->remainingQuota(),
            'original_price' => $originalPrice,
            'discount' => $discount,
            'final_price' => $finalPrice,
        ];
    }

    /**
     * Atomically release 1 reserved quota unit when an unpaid order is cancelled or expired.
     */
    public static function releaseQuotaById(?int $promoId): void
    {
        if (empty($promoId)) {
            return;
        }

        DB::transaction(function () use ($promoId) {
            $locked = self::where('id', $promoId)->lockForUpdate()->first();
            if ($locked && (int) $locked->used > 0) {
                $locked->used = (int) $locked->used - 1;
                $locked->save();
            }
        });
    }

    public function orders()
    {
        return $this->hasMany(Orders::class, 'promo_id');
    }
}
