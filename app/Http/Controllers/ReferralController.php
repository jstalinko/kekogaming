<?php

namespace App\Http\Controllers;

use App\Models\ReferralCommission;
use App\Models\ReferralWithdrawal;
use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReferralController extends Controller
{
    /**
     * Capture referral code from /ref/{code} link, store cookie, and redirect home.
     */
    public function capture(Request $request, string $code)
    {
        $referrer = ReferralService::findReferrerByCode($code);

        if (!$referrer) {
            return redirect('/')->with('error', 'Kode referral tidak valid atau tidak ditemukan.');
        }

        $cookie = cookie(
            ReferralService::COOKIE_NAME,
            $referrer->referral_code,
            ReferralService::COOKIE_MINUTES,
            '/',
            null,
            false,
            false
        );

        return redirect('/')
            ->withCookie($cookie)
            ->with('success', 'Kode referral ' . $referrer->referral_code . ' berhasil diterapkan!');
    }

    /**
     * Validate a referral code via API for the order page.
     */
    public function checkCode(Request $request)
    {
        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return response()->json([
                'success' => false,
                'message' => 'Masukkan kode referral terlebih dahulu.',
            ], 200);
        }

        $referrer = ReferralService::findReferrerByCode($code);
        if (!$referrer) {
            return response()->json([
                'success' => false,
                'message' => 'Kode referral tidak ditemukan.',
            ], 200);
        }

        if (auth()->check() && (int) $referrer->id === (int) auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat menggunakan kode referral milik sendiri.',
            ], 200);
        }

        return response()->json([
            'success' => true,
            'code' => $referrer->referral_code,
            'referrer_name' => $referrer->name,
            'message' => 'Kode referral valid (' . $referrer->name . ').',
        ], 200);
    }

    /**
     * Show user referral overview, commission history, and withdrawal request page.
     */
    public function userIndex()
    {
        $user = auth()->user();
        $summary = ReferralService::getUserSummary($user);
        $commissions = ReferralCommission::with(['order', 'service', 'product'])
            ->where('referrer_id', $user->id)
            ->orderBy('id', 'desc')
            ->get();
        $withdrawals = ReferralWithdrawal::where('user_id', $user->id)
            ->orderBy('id', 'desc')
            ->get();
        $referralLink = url('/ref/' . $user->referral_code);

        return view('user.referral', compact('user', 'summary', 'commissions', 'withdrawals', 'referralLink'));
    }

    /**
     * Submit a manual referral commission withdrawal request (BANK or E-WALLET).
     */
    public function userWithdraw(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|integer|min:1',
            'method_type' => 'required|in:bank,ewallet',
            'provider_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:100',
            'account_name' => 'required|string|max:150',
            'note' => 'nullable|string|max:500',
        ]);

        try {
            ReferralService::requestWithdrawal(auth()->user(), $validated);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect('/referral')->with('success', 'Permintaan penarikan komisi berhasil dikirim dan menunggu konfirmasi admin.');
    }

    /**
     * Admin referral commissions and withdrawal requests management view.
     */
    public function adminIndex()
    {
        $withdrawals = ReferralWithdrawal::with(['user', 'processor'])
            ->orderBy('id', 'desc')
            ->get();
        $commissions = ReferralCommission::with(['order', 'referrer', 'service', 'product'])
            ->orderBy('id', 'desc')
            ->get();

        $stats = [
            'total_available' => (int) ReferralCommission::where('status', ReferralCommission::STATUS_AVAILABLE)->sum('amount'),
            'total_pending' => (int) ReferralCommission::where('status', ReferralCommission::STATUS_PENDING)->sum('amount'),
            'pending_withdrawals_count' => (int) ReferralWithdrawal::where('status', ReferralWithdrawal::STATUS_PENDING)->count(),
            'pending_withdrawals_amount' => (int) ReferralWithdrawal::where('status', ReferralWithdrawal::STATUS_PENDING)->sum('amount'),
            'approved_withdrawals_amount' => (int) ReferralWithdrawal::where('status', ReferralWithdrawal::STATUS_APPROVED)->sum('amount'),
        ];

        return view('admin.referrals', compact('withdrawals', 'commissions', 'stats'));
    }

    /**
     * Admin approves a pending withdrawal request.
     */
    public function adminApproveWithdrawal(Request $request, int $id)
    {
        return $this->processWithdrawal($request, $id, ReferralWithdrawal::STATUS_APPROVED, 'Permintaan penarikan komisi berhasil disetujui.');
    }

    /**
     * Admin rejects a pending withdrawal request.
     */
    public function adminRejectWithdrawal(Request $request, int $id)
    {
        return $this->processWithdrawal($request, $id, ReferralWithdrawal::STATUS_REJECTED, 'Permintaan penarikan komisi ditolak dan saldo dikembalikan.');
    }

    private function processWithdrawal(Request $request, int $id, string $newStatus, string $successMessage)
    {
        $updated = DB::transaction(function () use ($request, $id, $newStatus) {
            $withdrawal = ReferralWithdrawal::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($withdrawal->status !== ReferralWithdrawal::STATUS_PENDING) {
                return false;
            }

            $withdrawal->status = $newStatus;
            $withdrawal->admin_note = trim((string) $request->input('admin_note', '')) ?: null;
            $withdrawal->processed_by = auth()->id();
            $withdrawal->processed_at = now();
            $withdrawal->save();

            return true;
        });

        if (!$updated) {
            return redirect('/adminpanel/referrals')->with('error', 'Permintaan penarikan sudah diproses sebelumnya.');
        }

        return redirect('/adminpanel/referrals')->with('success', $successMessage);
    }
}
