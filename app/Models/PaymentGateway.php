<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentGateway extends Model
{
    use HasFactory;

    public const MODE_AUTOMATIC = 'automatic';
    public const MODE_MANUAL = 'manual';
    public const MODE_BALANCE = 'balance';

    public const PROVIDER_TRIPAY = 'tripay';
    public const PROVIDER_MANUAL = 'manual';
    public const PROVIDER_BALANCE = 'balance';

    public const BALANCE_CODE = 'kekowallet';

    protected $table = 'payment_gateways';

    protected $fillable = [
        'code',
        'name',
        'mode',
        'group_name',
        'provider',
        'icon_url',
        'fee_flat',
        'fee_percent',
        'min_amount',
        'max_amount',
        'account_number',
        'account_name',
        'qr_image',
        'instructions',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'fee_flat' => 'integer',
        'fee_percent' => 'float',
        'min_amount' => 'integer',
        'max_amount' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function isAutomatic(): bool
    {
        return $this->mode === self::MODE_AUTOMATIC;
    }

    public function isManual(): bool
    {
        return $this->mode === self::MODE_MANUAL;
    }

    public function isBalance(): bool
    {
        return $this->mode === self::MODE_BALANCE || $this->code === self::BALANCE_CODE;
    }

    /**
     * Authoritative server-side fee calculation in IDR (always >= 0).
     */
    public function calculateFee(int $baseAmount): int
    {
        $flat = max(0, (int) $this->fee_flat);
        $percent = max(0.0, (float) $this->fee_percent);
        $percentFee = ($baseAmount * $percent) / 100;

        return max(0, (int) round($flat + $percentFee));
    }

    /**
     * Check whether a base product amount is allowed by this gateway's limits.
     */
    public function supportsAmount(int $baseAmount): bool
    {
        if ($this->min_amount > 0 && $baseAmount < $this->min_amount) {
            return false;
        }

        if ($this->max_amount !== null && $this->max_amount > 0 && $baseAmount > $this->max_amount) {
            return false;
        }

        return true;
    }

    /**
     * Split newline-separated instructions into clean steps.
     *
     * @return array<int, string>
     */
    public function instructionSteps(): array
    {
        $raw = trim((string) $this->instructions);
        if ($raw === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        return array_values(array_filter(array_map('trim', $lines), static fn ($line) => $line !== ''));
    }

    /**
     * Resolve icon URL to full asset URL when stored locally.
     */
    public function resolvedIconUrl(): ?string
    {
        if (empty($this->icon_url)) {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $this->icon_url)) {
            return $this->icon_url;
        }

        return asset($this->icon_url);
    }

    /**
     * Resolve QR image path to full asset URL when stored locally.
     */
    public function resolvedQrImageUrl(): ?string
    {
        if (empty($this->qr_image)) {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $this->qr_image)) {
            return $this->qr_image;
        }

        return asset($this->qr_image);
    }

    /**
     * Format gateway row for /api/payment/channels response.
     */
    public function toChannelPayload(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'mode' => $this->mode,
            'group' => $this->group_name ?: ($this->isBalance() ? 'Saldo Akun' : ($this->isManual() ? 'Manual Transfer' : 'Otomatis')),
            'provider' => $this->provider,
            'icon_url' => $this->resolvedIconUrl(),
            'total_fee' => [
                'flat' => (int) $this->fee_flat,
                'percent' => (float) $this->fee_percent,
            ],
            'min_amount' => (int) $this->min_amount,
            'max_amount' => $this->max_amount !== null ? (int) $this->max_amount : null,
            'account_number' => $this->isManual() ? $this->account_number : null,
            'account_name' => $this->isManual() ? $this->account_name : null,
            'active' => (bool) $this->is_active,
        ];
    }
}
