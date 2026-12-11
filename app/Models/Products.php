<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Products extends Model
{
    use HasFactory;

    public function service()
    {
        return $this->belongsTo(Services::class , 'service_id', 'id');
    }

    public function provider()
    {
        return $this->belongsTo(Providers::class , 'provider_id', 'id');
    }

    public function orders()
    {
        return $this->hasMany(Orders::class , 'product_id', 'id');
    }

    /**
     * Get the effective reseller price, defaulting to a 5% discount from sell price.
     */
    public function effectiveResellerPrice(): int
    {
        if ($this->reseller_price !== null) {
            return (int) $this->reseller_price;
        }

        return (int) round((int) $this->price - ((int) $this->price * 0.05));
    }

    // public function users()
    // {
    //     return $this->hasManyThrough(User::class, Orders::class);
    // }

    // public function providers()
    // {
    //     return $this->hasManyThrough(Providers::class, Orders::class);
    // }

    // public function services()
    // {
    //     return $this->hasManyThrough(Services::class, Orders::class);
    // }


}
