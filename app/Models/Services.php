<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Services extends Model
{
    use HasFactory;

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
