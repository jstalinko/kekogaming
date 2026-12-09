@extends('_lyt.app')

@section('content')
    <link rel="stylesheet" href="{{ asset('assets/frontend/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/frontend/custom.css') }}">
    <style>
        .page-wrapper {
            background-color: #08080c !important;
            background-image: radial-gradient(circle at 20% 10%, rgba(255, 42, 133, 0.08) 0%, transparent 40%);
            color: #f4f4f8 !important;
            min-height: 100vh;
        }
        .cyber-stat-box {
            background: linear-gradient(135deg, rgba(255, 42, 133, 0.14) 0%, rgba(19, 19, 29, 0.96) 100%);
            border: 1px solid rgba(255, 42, 133, 0.28);
            border-radius: 16px;
            padding: 1.25rem;
            height: 100%;
        }
    </style>

    <div class="container py-3">
        <!-- Referral Code & Link Card -->
        <div class="cyber-step-card mb-4">
            <div class="cyber-step-header">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa-solid fa-share-nodes"></i></span>
                    <div>
                        <h5 class="cyber-step-title">Program Referral & Komisi</h5>
                        <small class="text-muted" style="font-size: 0.78rem;">Bagikan kode atau link referral Anda untuk mendapatkan komisi dari setiap transaksi selesai</small>
                    </div>
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="cyber-stat-box">
                            <span class="badge rounded-pill bg-success mb-2">AVAILABLE</span>
                            <h3 class="fw-bold text-success font-cyber mb-1">{{ rupiah($summary['available']) }}</h3>
                            <small class="text-muted">Komisi siap ditarik ke Bank / E-Wallet</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="cyber-stat-box" style="background: linear-gradient(135deg, rgba(255, 193, 7, 0.12) 0%, rgba(19, 19, 29, 0.96) 100%); border-color: rgba(255, 193, 7, 0.32);">
                            <span class="badge rounded-pill bg-warning text-dark mb-2">PENDING</span>
                            <h3 class="fw-bold text-warning font-cyber mb-1">{{ rupiah($summary['pending']) }}</h3>
                            <small class="text-muted">Menunggu transaksi selesai diproses</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="cyber-stat-box" style="background: linear-gradient(135deg, rgba(25, 25, 40, 0.95) 0%, rgba(15, 15, 24, 0.98) 100%);">
                            <span class="badge rounded-pill mb-2" style="background: rgba(255,255,255,0.1); color: #e2e2f0;">WITHDRAWN</span>
                            <h3 class="fw-bold text-pink-light font-cyber mb-1">{{ rupiah($summary['withdrawn_approved']) }}</h3>
                            <small class="text-muted">Total komisi dicairkan ({{ $summary['total_referrals'] }} transaksi referral)</small>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold text-light">Kode Referral Unik</label>
                        <div class="input-group">
                            <input type="text" id="refCodeInput" class="form-control fw-bold text-pink-light font-cyber" value="{{ $user->referral_code }}" readonly>
                            <button type="button" class="btn btn-outline-danger" onclick="copyTextValue('refCodeInput')">
                                <i class="fa-regular fa-copy me-1"></i> Salin
                            </button>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold text-light">Link Referral (Auto-fill Cookies)</label>
                        <div class="input-group">
                            <input type="text" id="refLinkInput" class="form-control text-white" value="{{ $referralLink }}" readonly>
                            <button type="button" class="btn btn-primary" onclick="copyTextValue('refLinkInput')">
                                <i class="fa-regular fa-copy me-1"></i> Salin Link
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Manual Withdrawal Form -->
            <div class="col-lg-5">
                <div class="cyber-step-card h-100">
                    <div class="cyber-step-header">
                        <div class="cyber-step-title-group">
                            <span class="cyber-step-number"><i class="fa-solid fa-money-bill-transfer"></i></span>
                            <div>
                                <h5 class="cyber-step-title">Tarik Komisi (Manual Admin)</h5>
                                <small class="text-muted" style="font-size: 0.76rem;">Cairkan komisi Available ke BANK atau E-WALLET</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        @if ($errors->any())
                            <div class="alert alert-danger rounded-3 border-0 mb-3">
                                <ul class="mb-0 ps-3 small">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('user.referral.withdraw') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label for="method_type" class="form-label small fw-semibold text-light">Metode Penarikan</label>
                                <select name="method_type" id="method_type" class="form-select" required>
                                    <option value="bank" {{ old('method_type') === 'bank' ? 'selected' : '' }}>BANK Transfer</option>
                                    <option value="ewallet" {{ old('method_type') === 'ewallet' ? 'selected' : '' }}>E-WALLET (DANA / OVO / GoPay / ShopeePay)</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="provider_name" class="form-label small fw-semibold text-light">Nama Bank / E-Wallet</label>
                                <input type="text" name="provider_name" id="provider_name" class="form-control"
                                    value="{{ old('provider_name') }}" placeholder="Contoh: BCA, BRI, Mandiri, DANA, OVO, GoPay" required>
                            </div>

                            <div class="mb-3">
                                <label for="account_number" class="form-label small fw-semibold text-light">Nomor Rekening / No. E-Wallet</label>
                                <input type="text" name="account_number" id="account_number" class="form-control"
                                    value="{{ old('account_number') }}" placeholder="Masukkan nomor rekening / HP e-wallet" required>
                            </div>

                            <div class="mb-3">
                                <label for="account_name" class="form-label small fw-semibold text-light">Nama Pemilik Rekening / Akun (A/N)</label>
                                <input type="text" name="account_name" id="account_name" class="form-control"
                                    value="{{ old('account_name') }}" placeholder="Nama lengkap sesuai rekening / e-wallet" required>
                            </div>

                            <div class="mb-3">
                                <label for="amount" class="form-label small fw-semibold text-light">
                                    Nominal Penarikan <span class="text-success">(Maks: {{ rupiah($summary['available']) }})</span>
                                </label>
                                <input type="number" name="amount" id="amount" class="form-control"
                                    min="1" max="{{ $summary['available'] }}" value="{{ old('amount') }}"
                                    placeholder="Masukkan nominal penarikan" required>
                            </div>

                            <div class="mb-4">
                                <label for="note" class="form-label small fw-semibold text-light">Catatan (Opsional)</label>
                                <textarea name="note" id="note" rows="2" class="form-control" placeholder="Catatan tambahan untuk admin...">{{ old('note') }}</textarea>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2" {{ $summary['available'] <= 0 ? 'disabled' : '' }}>
                                <i class="fa-solid fa-paper-plane me-1"></i> Ajukan Penarikan Komisi
                            </button>
                            @if ($summary['available'] <= 0)
                                <small class="text-muted d-block text-center mt-2">
                                    Belum ada komisi berstatus Available yang dapat ditarik.
                                </small>
                            @endif
                        </form>
                    </div>
                </div>
            </div>

            <!-- Withdrawal Request History -->
            <div class="col-lg-7">
                <div class="cyber-step-card h-100">
                    <div class="cyber-step-header">
                        <div class="cyber-step-title-group">
                            <span class="cyber-step-number"><i class="fa-solid fa-clock-rotate-left"></i></span>
                            <div>
                                <h5 class="cyber-step-title">Riwayat Penarikan Komisi</h5>
                                <small class="text-muted" style="font-size: 0.76rem;">Status pengajuan penarikan manual oleh admin</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4 table-responsive">
                        <table class="table table-hover align-middle text-white">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Metode</th>
                                    <th>Tujuan</th>
                                    <th>Nominal</th>
                                    <th>Status</th>
                                    <th>Catatan Admin</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($withdrawals as $w)
                                    <tr>
                                        <td class="text-muted">#{{ $w->id }}</td>
                                        <td>
                                            <span class="badge rounded-pill" style="background: rgba(255,42,133,0.16); color: #ff7ab8;">
                                                {{ strtoupper($w->method_type === 'ewallet' ? 'E-WALLET' : 'BANK') }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-white">{{ $w->provider_name }}</div>
                                            <small class="text-muted">{{ $w->account_number }} ({{ $w->account_name }})</small>
                                        </td>
                                        <td class="fw-bold text-pink-light">{{ rupiah($w->amount) }}</td>
                                        <td>
                                            @if ($w->status === 'approved')
                                                <span class="badge bg-success">APPROVED</span>
                                            @elseif ($w->status === 'rejected')
                                                <span class="badge bg-danger">REJECTED</span>
                                            @else
                                                <span class="badge bg-warning text-dark">PENDING</span>
                                            @endif
                                        </td>
                                        <td class="small text-muted">{{ $w->admin_note ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Commission History -->
        <div class="cyber-step-card">
            <div class="cyber-step-header">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa-solid fa-coins"></i></span>
                    <div>
                        <h5 class="cyber-step-title">Riwayat Komisi Referral</h5>
                        <small class="text-muted" style="font-size: 0.76rem;">Daftar komisi dari transaksi yang menggunakan kode referral Anda</small>
                    </div>
                </div>
            </div>
            <div class="card-body p-3 p-md-4 table-responsive">
                <table class="table table-hover align-middle text-white">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Invoice</th>
                            <th>Layanan / Produk</th>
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
    </div>
@endsection

@section('js')
    <script>
        function copyTextValue(inputId) {
            var input = document.getElementById(inputId);
            if (!input) return;
            navigator.clipboard.writeText(input.value).then(function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil Disalin',
                    text: input.value,
                    background: '#13131d',
                    color: '#fff',
                    confirmButtonColor: '#ff2a85'
                });
            });
        }
    </script>
@endsection
