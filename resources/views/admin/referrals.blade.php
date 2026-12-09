@extends('_lyt.app')

@section('content')
    @if (session('success'))
        <div class="alert alert-success rounded-3 border-0 mb-3" style="background: rgba(25, 135, 84, 0.2); color: #75b798;">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger rounded-3 border-0 mb-3" style="background: rgba(220, 53, 69, 0.2); color: #ea868f;">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
        </div>
    @endif

    <!-- Referral Stats Summary -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="cyber-step-card p-3 h-100">
                <small class="text-muted d-block mb-1">Komisi Available (Total)</small>
                <h4 class="fw-bold text-success font-cyber mb-0">{{ rupiah($stats['total_available']) }}</h4>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="cyber-step-card p-3 h-100">
                <small class="text-muted d-block mb-1">Komisi Pending (Total)</small>
                <h4 class="fw-bold text-warning font-cyber mb-0">{{ rupiah($stats['total_pending']) }}</h4>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="cyber-step-card p-3 h-100">
                <small class="text-muted d-block mb-1">Withdraw Pending ({{ $stats['pending_withdrawals_count'] }})</small>
                <h4 class="fw-bold text-pink-light font-cyber mb-0">{{ rupiah($stats['pending_withdrawals_amount']) }}</h4>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="cyber-step-card p-3 h-100">
                <small class="text-muted d-block mb-1">Withdraw Approved</small>
                <h4 class="fw-bold text-white font-cyber mb-0">{{ rupiah($stats['approved_withdrawals_amount']) }}</h4>
            </div>
        </div>
    </div>

    <!-- Withdrawal Requests Management -->
    <div class="cyber-step-card mb-4">
        <div class="cyber-step-header">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-money-bill-transfer"></i></span>
                <div>
                    <h5 class="cyber-step-title">Permintaan Penarikan Komisi (Withdrawals)</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Proses permintaan penarikan komisi manual ke BANK atau E-WALLET</small>
                </div>
            </div>
        </div>
        <div class="card-body p-3 p-md-4 table-responsive">
            <table class="table table-hover align-middle text-white">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Metode</th>
                        <th>Tujuan Rekening / E-Wallet</th>
                        <th>Nominal</th>
                        <th>Catatan User</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($withdrawals as $w)
                        <tr>
                            <td class="text-muted">#{{ $w->id }}</td>
                            <td>
                                <div class="fw-bold text-white">{{ $w->user?->name ?? '-' }}</div>
                                <small class="text-muted">{{ $w->user?->email ?? '' }} &bull; <code>{{ $w->user?->referral_code }}</code></small>
                            </td>
                            <td>
                                <span class="badge rounded-pill" style="background: rgba(255,42,133,0.16); color: #ff7ab8;">
                                    {{ strtoupper($w->method_type === 'ewallet' ? 'E-WALLET' : 'BANK') }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-white">{{ $w->provider_name }}</div>
                                <small class="text-muted">{{ $w->account_number }} (A/N {{ $w->account_name }})</small>
                            </td>
                            <td class="fw-bold text-pink-light">{{ rupiah($w->amount) }}</td>
                            <td class="small text-muted">{{ $w->note ?: '-' }}</td>
                            <td>
                                @if ($w->status === 'approved')
                                    <span class="badge bg-success">APPROVED</span>
                                    <small class="d-block text-muted mt-1">{{ $w->admin_note ?: '' }}</small>
                                @elseif ($w->status === 'rejected')
                                    <span class="badge bg-danger">REJECTED</span>
                                    <small class="d-block text-muted mt-1">{{ $w->admin_note ?: '' }}</small>
                                @else
                                    <span class="badge bg-warning text-dark">PENDING</span>
                                @endif
                            </td>
                            <td>
                                @if ($w->status === 'pending')
                                    <div class="d-flex flex-column gap-1">
                                        <form action="{{ route('adminpanel.referrals.approve', $w->id) }}" method="POST" class="d-flex gap-1">
                                            @csrf
                                            <input type="text" name="admin_note" class="form-control form-control-sm" placeholder="Catatan transfer (opsional)">
                                            <button type="submit" class="btn btn-sm btn-success text-nowrap">
                                                <i class="fa-solid fa-check me-1"></i> Approve
                                            </button>
                                        </form>
                                        <form action="{{ route('adminpanel.referrals.reject', $w->id) }}" method="POST" class="d-flex gap-1">
                                            @csrf
                                            <input type="text" name="admin_note" class="form-control form-control-sm" placeholder="Alasan tolak (opsional)">
                                            <button type="submit" class="btn btn-sm btn-outline-danger text-nowrap">
                                                <i class="fa-solid fa-xmark me-1"></i> Reject
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <small class="text-muted">
                                        Diproses {{ $w->processed_at ? $w->processed_at->format('d/m/Y H:i') : '-' }}
                                    </small>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Referral Commissions Log -->
    <div class="cyber-step-card">
        <div class="cyber-step-header">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-coins"></i></span>
                <div>
                    <h5 class="cyber-step-title">Semua Riwayat Komisi Referral</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Daftar seluruh komisi referral dari transaksi pengguna</small>
                </div>
            </div>
        </div>
        <div class="card-body p-3 p-md-4 table-responsive">
            <table class="table table-hover align-middle text-white">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Invoice</th>
                        <th>Referrer</th>
                        <th>Service / Product</th>
                        <th>Harga Order</th>
                        <th>Tarif</th>
                        <th>Komisi</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($commissions as $com)
                        <tr>
                            <td class="text-muted">#{{ $com->id }}</td>
                            <td class="fw-bold font-cyber text-pink-light">#{{ $com->order?->invoice ?? '-' }}</td>
                            <td>
                                <div class="fw-bold text-white">{{ $com->referrer?->name ?? '-' }}</div>
                                <small class="text-muted"><code>{{ $com->referral_code }}</code></small>
                            </td>
                            <td class="text-white">{{ $com->service?->name ?? '-' }} - {{ $com->product?->item ?? '-' }}</td>
                            <td>{{ rupiah($com->order_amount) }}</td>
                            <td class="small text-muted">
                                {{ $com->commission_type === 'fixed' ? rupiah($com->commission_value) : (rtrim(rtrim(number_format($com->commission_value, 2, '.', ''), '0'), '.') . '%') }}
                            </td>
                            <td class="fw-bold text-success">{{ rupiah($com->amount) }}</td>
                            <td>
                                @if ($com->status === 'available')
                                    <span class="badge bg-success">AVAILABLE</span>
                                @elseif ($com->status === 'cancelled')
                                    <span class="badge bg-danger">CANCELLED</span>
                                @else
                                    <span class="badge bg-warning text-dark">PENDING</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $com->created_at }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
