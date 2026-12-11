<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\ReferralService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'balance',
        'apikey',
        'referral_code',
        'level'
    ];

    protected static function booted()
    {
        static::creating(function (User $user) {
            if (empty($user->referral_code)) {
                $user->referral_code = ReferralService::generateUniqueCode();
            } else {
                $user->referral_code = strtoupper(trim($user->referral_code));
            }
        });
    }

    public function referralCommissions()
    {
        return $this->hasMany(ReferralCommission::class, 'referrer_id');
    }

    public function referralWithdrawals()
    {
        return $this->hasMany(ReferralWithdrawal::class, 'user_id');
    }

    public function hasPin(): bool
    {
        return !empty($this->pin);
    }

    public function verifyPin(string $pin): bool
    {
        return $this->hasPin() && Hash::check($pin, (string) $this->pin);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'pin',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
}
