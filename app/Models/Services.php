<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Services extends Model
{
    use HasFactory;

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
