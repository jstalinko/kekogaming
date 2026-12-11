<?php

namespace App\Services;

use App\Models\Orders;
use App\Models\ReferralCommission;
use App\Models\ReferralWithdrawal;
use App\Models\Services;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ReferralService
{
    public const COOKIE_NAME = 'referral_code';
    public const COOKIE_MINUTES = 60 * 24 * 30; // 30 days

    /**
     * Generate a unique uppercase alphanumeric referral code.
     */
    public static function generateUniqueCode(int $length = 8): string
    {
        do {
            $code = Str::upper(Str::random($length));
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }

    /**
     * Normalize and find a user by their referral code (case-insensitive).
     */
    public static function findReferrerByCode(?string $code): ?User
    {
        $normalized = strtoupper(trim((string) $code));
        if ($normalized === '') {
            return null;
        }

        return User::whereRaw('UPPER(referral_code) = ?', [$normalized])->first();
    }

    /**
     * Create or synchronize the referral commission record for an order.
     */
    public static function syncCommissionForOrder(Orders $order): ?ReferralCommission
    {
        if (empty($order->referrer_id) && empty($order->referral_code)) {
            return null;
        }

        $referrer = !empty($order->referrer_id)
            ? User::find($order->referrer_id)
            : self::findReferrerByCode($order->referral_code);

        if (!$referrer) {
            return null;
        }

        // Prevent self-referral
        if (!empty($order->user_id) && (int) $order->user_id === (int) $referrer->id) {
            return null;
        }

        $targetStatus = self::resolveCommissionStatus($order);
        $existing = ReferralCommission::where('order_id', $order->id)->first();

        if ($existing) {
            $existing->status = $targetStatus;
            if ($targetStatus === ReferralCommission::STATUS_AVAILABLE && $existing->available_at === null) {
                $existing->available_at = now();
            } elseif ($targetStatus !== ReferralCommission::STATUS_AVAILABLE) {
                $existing->available_at = null;
            }
            $existing->save();

            return $existing;
        }

        $product = $order->product()->with('service')->first();
        $service = $product?->service;
        $commissionType = $service?->referral_commission_type ?: Services::REFERRAL_TYPE_PERCENTAGE;
        $commissionValue = $service
            ? $service->effectiveReferralCommissionValue()
            : Services::DEFAULT_REFERRAL_PERCENTAGE;

        $netItemAmount = max(0, (int) $order->total - (int) $order->fee);
        $orderAmount = ((int) ($order->discount_amount ?? 0) > 0)
            ? $netItemAmount
            : (int) ($product?->price ?? $netItemAmount);
        $commissionAmount = $service
            ? $service->calculateReferralCommission($orderAmount)
            : (int) max(0, round($orderAmount * ($commissionValue / 100)));

        return ReferralCommission::create([
            'order_id' => $order->id,
            'referrer_id' => $referrer->id,
            'service_id' => $service?->id,
            'product_id' => $product?->id ?? $order->product_id,
            'referral_code' => $referrer->referral_code,
            'commission_type' => $commissionType,
            'commission_value' => $commissionValue,
            'order_amount' => $orderAmount,
            'amount' => $commissionAmount,
            'status' => $targetStatus,
            'available_at' => $targetStatus === ReferralCommission::STATUS_AVAILABLE ? now() : null,
        ]);
    }

    /**
     * Resolve commission status based on order payment and fulfillment statuses.
     */
    public static function resolveCommissionStatus(Orders $order): string
    {
        if ($order->status === 'completed' && $order->order_status === 'completed') {
            return ReferralCommission::STATUS_AVAILABLE;
        }

        if ($order->status === 'cancelled' || $order->order_status === 'cancelled') {
            return ReferralCommission::STATUS_CANCELLED;
        }

        return ReferralCommission::STATUS_PENDING;
    }

    /**
     * Compute referral commission summary metrics for a user.
     */
    public static function getUserSummary(User $user): array
    {
        $pending = (int) ReferralCommission::where('referrer_id', $user->id)
            ->where('status', ReferralCommission::STATUS_PENDING)
            ->sum('amount');

        $totalAvailableEarned = (int) ReferralCommission::where('referrer_id', $user->id)
            ->where('status', ReferralCommission::STATUS_AVAILABLE)
            ->sum('amount');

        $withdrawnPending = (int) ReferralWithdrawal::where('user_id', $user->id)
            ->where('status', ReferralWithdrawal::STATUS_PENDING)
            ->sum('amount');

        $withdrawnApproved = (int) ReferralWithdrawal::where('user_id', $user->id)
            ->where('status', ReferralWithdrawal::STATUS_APPROVED)
            ->sum('amount');

        $available = max(0, $totalAvailableEarned - ($withdrawnPending + $withdrawnApproved));

        $totalReferrals = (int) ReferralCommission::where('referrer_id', $user->id)
            ->where('status', '!=', ReferralCommission::STATUS_CANCELLED)
            ->count();

        return [
            'available' => $available,
            'pending' => $pending,
            'total_available_earned' => $totalAvailableEarned,
            'withdrawn_pending' => $withdrawnPending,
            'withdrawn_approved' => $withdrawnApproved,
            'total_earned' => $pending + $totalAvailableEarned,
            'total_referrals' => $totalReferrals,
        ];
    }

    /**
     * Create a manual withdrawal request for available commission.
     *
     * @throws InvalidArgumentException
     */
    public static function requestWithdrawal(User $user, array $data): ReferralWithdrawal
    {
        return DB::transaction(function () use ($user, $data) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
            $summary = self::getUserSummary($lockedUser);
            $amount = (int) ($data['amount'] ?? 0);

            if ($amount <= 0) {
                throw new InvalidArgumentException('Nominal penarikan harus lebih dari 0.');
            }

            if ($amount > $summary['available']) {
                throw new InvalidArgumentException('Saldo komisi available tidak mencukupi.');
            }

            return ReferralWithdrawal::create([
                'user_id' => $lockedUser->id,
                'amount' => $amount,
                'method_type' => $data['method_type'],
                'provider_name' => trim((string) $data['provider_name']),
                'account_number' => trim((string) $data['account_number']),
                'account_name' => trim((string) $data['account_name']),
                'note' => isset($data['note']) ? trim((string) $data['note']) : null,
                'status' => ReferralWithdrawal::STATUS_PENDING,
            ]);
        });
    }
}
