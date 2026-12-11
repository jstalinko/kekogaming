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

    <!-- Deposit Stats Summary -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="cyber-step-card p-3 h-100">
                <small class="text-muted d-block mb-1">Deposit Pending ({{ $stats['pending_count'] }})</small>
                <h4 class="fw-bold text-warning font-cyber mb-0">{{ rupiah($stats['pending_amount']) }}</h4>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="cyber-step-card p-3 h-100">
                <small class="text-muted d-block mb-1">Disetujui ({{ $stats['approved_count'] }})</small>
                <h4 class="fw-bold text-success font-cyber mb-0">{{ rupiah($stats['approved_amount']) }}</h4>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="cyber-step-card p-3 h-100">
                <small class="text-muted d-block mb-1">Ditolak ({{ $stats['rejected_count'] }})</small>
                <h4 class="fw-bold text-danger font-cyber mb-0">{{ rupiah($stats['rejected_amount']) }}</h4>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="cyber-step-card p-3 h-100">
                <small class="text-muted d-block mb-1">Total Request Deposit</small>
                <h4 class="fw-bold text-white font-cyber mb-0">{{ $stats['total_count'] }}</h4>
            </div>
        </div>
    </div>

    <!-- Deposit Requests Management -->
    <div class="cyber-step-card">
        <div class="cyber-step-header flex-wrap gap-2">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-wallet"></i></span>
                <div>
                    <h5 class="cyber-step-title">Permintaan Deposit Saldo (QRIS Manual)</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Verifikasi transfer QRIS masuk lalu setujui atau tolak penambahan saldo user</small>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <select id="filter_deposit_status" class="form-select form-select-sm" style="width: auto; min-width: 180px;" onchange="filterDepositsByStatus(this.value)" aria-label="Filter Status Deposit">
                    <option value="" {{ $selectedStatus === '' ? 'selected' : '' }}>Semua Status ({{ $stats['total_count'] }})</option>
                    <option value="pending" {{ $selectedStatus === 'pending' ? 'selected' : '' }}>Pending ({{ $stats['pending_count'] }})</option>
                    <option value="success" {{ $selectedStatus === 'success' ? 'selected' : '' }}>Disetujui ({{ $stats['approved_count'] }})</option>
                    <option value="failed" {{ $selectedStatus === 'failed' ? 'selected' : '' }}>Ditolak ({{ $stats['rejected_count'] }})</option>
                </select>
            </div>
        </div>
        <div class="card-body p-3 p-md-4 table-responsive">
            <table class="table table-hover align-middle text-white">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Pengirim (A/N)</th>
                        <th>Nominal Saldo</th>
                        <th>Total Transfer QRIS</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($deposits as $d)
                        <tr>
                            <td class="text-muted">#{{ $d->id }}</td>
                            <td>
                                <div class="fw-bold text-white">{{ $d->user?->name ?? 'User #' . $d->user_id }}</div>
                                <small class="text-muted d-block">{{ $d->user?->email ?? '-' }} @if ($d->user?->phone) &bull; {{ $d->user->phone }} @endif</small>
                                <small class="text-pink-light">Saldo saat ini: {{ rupiah((int) ($d->user?->balance ?? 0)) }}</small>
                            </td>
                            <td>
                                <div class="fw-semibold text-white">{{ $d->sender_name ?: '-' }}</div>
                                <small class="text-muted">{{ $d->description }}</small>
                            </td>
                            <td class="fw-bold text-white">{{ rupiah($d->amount) }}</td>
                            <td>
                                <div class="fw-bold text-pink-light">{{ rupiah($d->total_transfer ?? $d->amount) }}</div>
                                @if ($d->unique_code !== null && (int) $d->unique_code > 0)
                                    <span class="badge rounded-pill" style="background: rgba(255,42,133,0.16); color: #ff7ab8;">
                                        Kode Unik +{{ $d->unique_code }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if ($d->status === \App\Models\Mutasi::STATUS_SUCCESS)
                                    <span class="badge bg-success">APPROVED</span>
                                    @if ($d->admin_note)
                                        <small class="d-block text-muted mt-1">{{ $d->admin_note }}</small>
                                    @endif
                                @elseif ($d->status === \App\Models\Mutasi::STATUS_FAILED)
                                    <span class="badge bg-danger">REJECTED</span>
                                    @if ($d->admin_note)
                                        <small class="d-block text-muted mt-1">{{ $d->admin_note }}</small>
                                    @endif
                                @else
                                    <span class="badge bg-warning text-dark">PENDING</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $d->created_at }}</td>
                            <td>
                                @if ($d->status === \App\Models\Mutasi::STATUS_PENDING)
                                    <div class="d-flex flex-column gap-1" style="min-width: 240px;">
                                        <form action="{{ route('adminpanel.deposits.approve', $d->id) }}" method="POST" class="d-flex gap-1">
                                            @csrf
                                            <input type="text" name="admin_note" class="form-control form-control-sm" placeholder="Catatan konfirmasi (opsional)">
                                            <button type="submit" class="btn btn-sm btn-success text-nowrap">
                                                <i class="fa-solid fa-check me-1"></i> Approve
                                            </button>
                                        </form>
                                        <form action="{{ route('adminpanel.deposits.reject', $d->id) }}" method="POST" class="d-flex gap-1">
                                            @csrf
                                            <input type="text" name="admin_note" class="form-control form-control-sm" placeholder="Alasan tolak (opsional)">
                                            <button type="submit" class="btn btn-sm btn-outline-danger text-nowrap">
                                                <i class="fa-solid fa-xmark me-1"></i> Reject
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <small class="text-muted d-block">
                                        Diproses {{ $d->processed_at ? $d->processed_at->format('d/m/Y H:i') : ($d->updated_at ? $d->updated_at->format('d/m/Y H:i') : '-') }}
                                    </small>
                                    @if ($d->processor)
                                        <small class="text-muted">oleh {{ $d->processor->name }}</small>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada permintaan deposit saldo.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('js')
    <script>
        function filterDepositsByStatus(status) {
            var baseUrl = "{{ route('adminpanel.deposits') }}";
            window.location.href = status ? (baseUrl + '?status=' + encodeURIComponent(status)) : baseUrl;
        }
    </script>
@endsection
