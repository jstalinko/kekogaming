<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Services extends Model
{
    use HasFactory;

    public const REFERRAL_TYPE_PERCENTAGE = 'percentage';
    public const REFERRAL_TYPE_FIXED = 'fixed';
    public const DEFAULT_REFERRAL_PERCENTAGE = 0.3;
    public const DEFAULT_REFERRAL_FIXED = 200;

    protected $casts = [
        'active' => 'boolean',
        'referral_commission_value' => 'float',
    ];

    /**
     * Return the effective referral commission value using service defaults when unset.
     */
    public function effectiveReferralCommissionValue(): float
    {
        if ($this->referral_commission_value !== null) {
            return (float) $this->referral_commission_value;
        }

        return ($this->referral_commission_type === self::REFERRAL_TYPE_FIXED)
            ? self::DEFAULT_REFERRAL_FIXED
            : self::DEFAULT_REFERRAL_PERCENTAGE;
    }

    /**
     * Calculate the referral commission amount in Rupiah for a given order amount.
     */
    public function calculateReferralCommission(int|float $orderAmount): int
    {
        $value = $this->effectiveReferralCommissionValue();

        if ($this->referral_commission_type === self::REFERRAL_TYPE_FIXED) {
            return (int) max(0, round($value));
        }

        return (int) max(0, round($orderAmount * ($value / 100)));
    }

    /**
     * Human-readable commission display label.
     */
    public function referralCommissionLabel(): string
    {
        $value = $this->effectiveReferralCommissionValue();

        if ($this->referral_commission_type === self::REFERRAL_TYPE_FIXED) {
            return rupiah($value);
        }

        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') . '%';
    }

    /**
     * Scope a query to only include active services.
     */
    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public const CATEGORIES = [
        'game' => [
            'label' => 'Top Up Game',
            'icon' => 'fa-gamepad',
            'fallback_sub' => 'Top Up Instant',
        ],
        'pulsa' => [
            'label' => 'Pulsa',
            'icon' => 'fa-mobile-screen-button',
            'fallback_sub' => 'All Operator',
        ],
        'voucher' => [
            'label' => 'Voucher',
            'icon' => 'fa-ticket',
            'fallback_sub' => 'Voucher Digital',
        ],
        'token' => [
            'label' => 'Token',
            'icon' => 'fa-bolt',
            'fallback_sub' => 'Token Listrik',
        ],
        'pln' => [
            'label' => 'PLN',
            'icon' => 'fa-plug',
            'fallback_sub' => 'Layanan PLN',
        ],
        'prepaid' => [
            'label' => 'Prepaid',
            'icon' => 'fa-sim-card',
            'fallback_sub' => 'Layanan Prabayar',
        ],
        'postpaid' => [
            'label' => 'Postpaid',
            'icon' => 'fa-file-invoice-dollar',
            'fallback_sub' => 'Layanan Pascabayar',
        ],
        'sosmed' => [
            'label' => 'Sosmed',
            'icon' => 'fa-share-nodes',
            'fallback_sub' => 'Social Media',
        ],
        'internet' => [
            'label' => 'Internet',
            'icon' => 'fa-wifi',
            'fallback_sub' => 'Kuota Data',
        ],
        'lainnya' => [
            'label' => 'Lainnya',
            'icon' => 'fa-tv',
            'fallback_sub' => 'Instant',
        ],
    ];

    public function products()
    {
        return $this->hasMany(Products::class , 'service_id');
    }

    public function orders()
    {
        return $this->hasManyThrough(Orders::class, Products::class);
    }

    public function providers()
    {
        return $this->hasManyThrough(Providers::class, Products::class);
    }

    public function users()
    {
        return $this->hasManyThrough(User::class, Products::class);
    }

    

    
}
