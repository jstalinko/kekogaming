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

    <!-- Payment Stats Summary -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="cyber-step-card p-3 h-100">
                <small class="text-muted d-block mb-1">Total Payment Aktif</small>
                <h4 class="fw-bold text-white font-cyber mb-0">{{ $stats['active'] }} <small class="fs-6 text-muted">/ {{ $stats['total'] }}</small></h4>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="cyber-step-card p-3 h-100">
                <small class="text-muted d-block mb-1">Otomatis (TriPay)</small>
                <h4 class="fw-bold text-info font-cyber mb-0">{{ $stats['automatic_active'] }} <small class="fs-6 text-muted">/ {{ $stats['automatic'] }}</small></h4>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="cyber-step-card p-3 h-100">
                <small class="text-muted d-block mb-1">Manual Transfer</small>
                <h4 class="fw-bold text-pink-light font-cyber mb-0">{{ $stats['manual_active'] }} <small class="fs-6 text-muted">/ {{ $stats['manual'] }}</small></h4>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="cyber-step-card p-3 h-100">
                <small class="text-muted d-block mb-1">Saldo Akun (Login Only)</small>
                <h4 class="fw-bold {{ $stats['balance_active'] ? 'text-success' : 'text-danger' }} font-cyber mb-0">
                    {{ $stats['balance_active'] ? 'AKTIF' : 'NONAKTIF' }}
                </h4>
            </div>
        </div>
    </div>

    <!-- Payment Gateways Table -->
    <div class="cyber-step-card">
        <div class="cyber-step-header flex-wrap gap-2">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-credit-card"></i></span>
                <div>
                    <h5 class="cyber-step-title">Payment Gateway Management</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Kelola metode pembayaran Otomatis (TriPay), Manual Transfer, dan Saldo Akun</small>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <select id="filter_payment_mode" class="form-select form-select-sm" style="width: auto; min-width: 175px;" onchange="filterPaymentsByMode(this.value)" aria-label="Filter Mode Payment">
                    <option value="" {{ $selectedMode === '' ? 'selected' : '' }}>Semua Mode ({{ $stats['total'] }})</option>
                    <option value="automatic" {{ $selectedMode === 'automatic' ? 'selected' : '' }}>Otomatis / TriPay ({{ $stats['automatic'] }})</option>
                    <option value="manual" {{ $selectedMode === 'manual' ? 'selected' : '' }}>Manual Transfer ({{ $stats['manual'] }})</option>
                    <option value="balance" {{ $selectedMode === 'balance' ? 'selected' : '' }}>Saldo Akun</option>
                </select>
                <form action="{{ route('adminpanel.payments.sync') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-info px-3">
                        <i class="fa-solid fa-arrows-rotate me-1"></i> Sync dari TriPay
                    </button>
                </form>
                <a href="{{ route('adminpanel.payments.add') }}" class="btn btn-sm btn-primary px-3">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Manual Transfer
                </a>
            </div>
        </div>

        <div class="card-body p-3 p-md-4 table-responsive">
            <table class="table table-hover align-middle text-white">
                <thead class="table-light">
                    <tr>
                        <th>Urutan</th>
                        <th>Payment Method</th>
                        <th>Mode &amp; Grup</th>
                        <th>Tujuan / Detail</th>
                        <th>Biaya Admin</th>
                        <th>Limit Nominal</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($gateways as $gw)
                        <tr>
                            <td class="text-muted small">#{{ $gw->sort_order }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($gw->resolvedIconUrl())
                                        <div class="bg-white rounded-2 p-1 d-flex align-items-center justify-content-center" style="width: 44px; height: 28px;">
                                            <img src="{{ $gw->resolvedIconUrl() }}" alt="{{ $gw->name }}" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                        </div>
                                    @else
                                        <div class="rounded-2 d-flex align-items-center justify-content-center" style="width: 44px; height: 28px; background: rgba(255,42,133,0.16); color: #ff7ab8;">
                                            <i class="fa-solid {{ $gw->isBalance() ? 'fa-wallet' : ($gw->isManual() ? 'fa-building-columns' : 'fa-bolt') }}"></i>
                                        </div>
                                    @endif
                                    <div>
                                        <div class="fw-bold text-white">{{ $gw->name }}</div>
                                        <small class="text-muted"><code>{{ $gw->code }}</code></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($gw->isAutomatic())
                                    <span class="badge bg-info text-dark">OTOMATIS (TRIPAY)</span>
                                @elseif ($gw->isBalance())
                                    <span class="badge bg-success">SALDO AKUN (LOGIN ONLY)</span>
                                @else
                                    <span class="badge" style="background: rgba(255,42,133,0.22); color: #ff7ab8;">MANUAL TRANSFER</span>
                                @endif
                                <small class="d-block text-muted mt-1">{{ $gw->group_name ?: '-' }}</small>
                            </td>
                            <td class="small">
                                @if ($gw->isManual())
                                    @if ($gw->account_number)
                                        <div class="fw-semibold text-white">{{ $gw->account_number }}</div>
                                    @endif
                                    @if ($gw->account_name)
                                        <div class="text-muted">A/N {{ $gw->account_name }}</div>
                                    @endif
                                    @if ($gw->resolvedQrImageUrl())
                                        <span class="badge rounded-pill bg-secondary mt-1"><i class="fa-solid fa-qrcode me-1"></i>QRIS Tersedia</span>
                                    @endif
                                @elseif ($gw->isBalance())
                                    <span class="text-muted">Potong saldo user login otomatis</span>
                                @else
                                    <span class="text-muted">API TriPay ({{ strtoupper($gw->provider) }})</span>
                                @endif
                            </td>
                            <td class="small">
                                @if ((int) $gw->fee_flat === 0 && (float) $gw->fee_percent === 0.0)
                                    <span class="text-success fw-semibold">Gratis</span>
                                @else
                                    <div class="text-white">
                                        @if ((int) $gw->fee_flat > 0)
                                            {{ rupiah($gw->fee_flat) }}
                                        @endif
                                        @if ((int) $gw->fee_flat > 0 && (float) $gw->fee_percent > 0)
                                            +
                                        @endif
                                        @if ((float) $gw->fee_percent > 0)
                                            {{ rtrim(rtrim(number_format($gw->fee_percent, 2, '.', ''), '0'), '.') }}%
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="small text-muted">
                                Min: <span class="text-white">{{ rupiah($gw->min_amount) }}</span>
                                @if ($gw->max_amount)
                                    <br>Max: <span class="text-white">{{ rupiah($gw->max_amount) }}</span>
                                @endif
                            </td>
                            <td>
                                <form action="{{ route('adminpanel.payments.toggle', $gw->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm rounded-pill px-3 {{ $gw->is_active ? 'btn-success' : 'btn-outline-secondary' }}">
                                        <i class="fa-solid {{ $gw->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }} me-1"></i>
                                        {{ $gw->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('adminpanel.payments.edit', $gw->id) }}" class="btn btn-sm btn-primary" title="Edit">
                                        <i class="fa-solid fa-edit"></i> Edit
                                    </a>
                                    @if (!$gw->isBalance())
                                        <form action="{{ route('adminpanel.payments.delete', $gw->id) }}" method="POST" onsubmit="return confirm('Hapus metode pembayaran {{ $gw->name }}?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                Belum ada metode pembayaran. Klik <strong>Sync dari TriPay</strong> atau <strong>Tambah Manual Transfer</strong>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('js')
    <script>
        function filterPaymentsByMode(mode) {
            var baseUrl = "{{ route('adminpanel.payments') }}";
            window.location.href = mode ? (baseUrl + '?mode=' + encodeURIComponent(mode)) : baseUrl;
        }
    </script>
@endsection
