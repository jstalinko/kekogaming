<?php

namespace App\Http\Controllers;

use App\Models\Mutasi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DepositController extends Controller
{
    /**
     * Admin deposit requests monitoring & confirmation view.
     */
    public function adminIndex(Request $request)
    {
        $selectedStatus = $request->query('status');
        if (!in_array($selectedStatus, [Mutasi::STATUS_PENDING, Mutasi::STATUS_SUCCESS, Mutasi::STATUS_FAILED], true)) {
            $selectedStatus = '';
        }

        $query = Mutasi::with(['user', 'processor'])
            ->where('type', Mutasi::TYPE_IN)
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('id', 'desc');

        if ($selectedStatus !== '') {
            $query->where('status', $selectedStatus);
        }

        $deposits = $query->get();

        $baseQuery = Mutasi::where('type', Mutasi::TYPE_IN);
        $stats = [
            'pending_count' => (int) (clone $baseQuery)->where('status', Mutasi::STATUS_PENDING)->count(),
            'pending_amount' => (int) (clone $baseQuery)->where('status', Mutasi::STATUS_PENDING)->sum('amount'),
            'approved_count' => (int) (clone $baseQuery)->where('status', Mutasi::STATUS_SUCCESS)->count(),
            'approved_amount' => (int) (clone $baseQuery)->where('status', Mutasi::STATUS_SUCCESS)->sum('amount'),
            'rejected_count' => (int) (clone $baseQuery)->where('status', Mutasi::STATUS_FAILED)->count(),
            'rejected_amount' => (int) (clone $baseQuery)->where('status', Mutasi::STATUS_FAILED)->sum('amount'),
            'total_count' => (int) (clone $baseQuery)->count(),
        ];

        return view('admin.deposits', compact('deposits', 'stats', 'selectedStatus'));
    }

    /**
     * Admin approves a pending QRIS deposit request and credits user balance.
     */
    public function adminApprove(Request $request, int $id)
    {
        $result = DB::transaction(function () use ($request, $id) {
            $deposit = Mutasi::where('id', $id)
                ->where('type', Mutasi::TYPE_IN)
                ->lockForUpdate()
                ->firstOrFail();

            if ($deposit->status !== Mutasi::STATUS_PENDING) {
                return null;
            }

            $deposit->status = Mutasi::STATUS_SUCCESS;
            $deposit->admin_note = trim((string) $request->input('admin_note', '')) ?: null;
            $deposit->processed_by = auth()->id();
            $deposit->processed_at = now();
            $deposit->save();

            $user = User::where('id', $deposit->user_id)->lockForUpdate()->first();
            if ($user) {
                $user->balance = (int) $user->balance + (int) $deposit->amount;
                $user->save();
            }

            return [
                'amount' => (int) $deposit->amount,
                'user_name' => $user?->name ?? 'User #' . $deposit->user_id,
            ];
        });

        if ($result === null) {
            return redirect()->route('adminpanel.deposits')
                ->with('error', 'Request deposit sudah diproses sebelumnya.');
        }

        return redirect()->route('adminpanel.deposits')
            ->with('success', 'Deposit ' . rupiah($result['amount']) . ' untuk ' . $result['user_name'] . ' berhasil disetujui dan saldo telah ditambahkan.');
    }

    /**
     * Admin rejects a pending QRIS deposit request without adding balance.
     */
    public function adminReject(Request $request, int $id)
    {
        $result = DB::transaction(function () use ($request, $id) {
            $deposit = Mutasi::where('id', $id)
                ->where('type', Mutasi::TYPE_IN)
                ->lockForUpdate()
                ->firstOrFail();

            if ($deposit->status !== Mutasi::STATUS_PENDING) {
                return null;
            }

            $deposit->status = Mutasi::STATUS_FAILED;
            $deposit->admin_note = trim((string) $request->input('admin_note', '')) ?: null;
            $deposit->processed_by = auth()->id();
            $deposit->processed_at = now();
            $deposit->save();

            $user = User::find($deposit->user_id);

            return [
                'amount' => (int) $deposit->amount,
                'user_name' => $user?->name ?? 'User #' . $deposit->user_id,
            ];
        });

        if ($result === null) {
            return redirect()->route('adminpanel.deposits')
                ->with('error', 'Request deposit sudah diproses sebelumnya.');
        }

        return redirect()->route('adminpanel.deposits')
            ->with('success', 'Deposit ' . rupiah($result['amount']) . ' untuk ' . $result['user_name'] . ' berhasil ditolak.');
    }
}
