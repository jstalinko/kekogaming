<?php

namespace App\Models;

use App\Services\ReferralService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Orders extends Model
{
    use HasFactory;

    protected static function booted()
    {
        static::saved(function (Orders $order) {
            ReferralService::syncCommissionForOrder($order);
        });
    }

    public function product()
    {
        return $this->belongsTo(Products::class);
    }
    public function user()
    {
        return $this->belongsTo(User::class)->withDefault(function ($user , $orders) {
            $user->name = 'Guest';
            $user->email = $orders->phone;
        });
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referralCommission()
    {
        return $this->hasOne(ReferralCommission::class, 'order_id');
    }

    public function promo()
    {
        return $this->belongsTo(Promo::class, 'promo_id');
    }

  
    
}
