<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReferralCommission extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'order_id',
        'referrer_id',
        'service_id',
        'product_id',
        'referral_code',
        'commission_type',
        'commission_value',
        'order_amount',
        'amount',
        'status',
        'available_at',
    ];

    protected $casts = [
        'commission_value' => 'float',
        'order_amount' => 'integer',
        'amount' => 'integer',
        'available_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Orders::class, 'order_id');
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function service()
    {
        return $this->belongsTo(Services::class, 'service_id');
    }

    public function product()
    {
        return $this->belongsTo(Products::class, 'product_id');
    }
}
