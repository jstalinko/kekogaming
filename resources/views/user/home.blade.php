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
            transition: all 0.25s ease;
        }
        .cyber-stat-box:hover {
            border-color: #ff2a85;
            box-shadow: 0 8px 24px rgba(255, 42, 133, 0.2);
        }
    </style>

    <div class="container py-3">
        <div class="row g-4">
            <div class="col-lg-8">
                <!-- User Balance & Spend Summary -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <div class="cyber-stat-box d-flex flex-column justify-content-between">
                            <div>
                                <span class="badge rounded-pill mb-2" style="background: rgba(255, 42, 133, 0.2); color: #ff7ab8;">
                                    <i class="fa fa-wallet me-1"></i> SALDO AKUN
                                </span>
                                <h3 class="fw-bold text-white font-cyber mb-1">{{ rupiah(auth()->user()->balance) }}</h3>
                                <p class="text-muted small mb-3">Saldo aktif siap digunakan</p>
                            </div>
                            <div>
                                <a href="/saldo/deposit" class="btn btn-primary btn-sm rounded-pill px-4">
                                    <i class="fa fa-plus-circle me-1"></i> Deposit Saldo
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="cyber-stat-box d-flex flex-column justify-content-between"
                            style="background: linear-gradient(135deg, rgba(25, 25, 40, 0.95) 0%, rgba(15, 15, 24, 0.98) 100%);">
                            <div>
                                <span class="badge rounded-pill mb-2" style="background: rgba(255, 255, 255, 0.08); color: #d0d0e0;">
                                    <i class="fa fa-chart-line text-pink me-1"></i> TOTAL TRANSAKSI
                                </span>
                                <h3 class="fw-bold text-pink-light font-cyber mb-1">{{ rupiah($cost) }}</h3>
                                <p class="text-muted small mb-3">Akumulasi pembelian selesai</p>
                            </div>
                                <div>
                                    <a href="/saldo/mutasi" class="btn btn-outline-danger btn-sm rounded-pill px-4">
                                        <i class="fa fa-exchange-alt text-pink me-1"></i> Cek Mutasi
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                <!-- Transaction PIN Security Card -->
                @php
                    $userHasPin = auth()->user()->hasPin();
                @endphp
                <div class="cyber-step-card p-3 p-md-4 mb-4" id="pin-setup">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3 pb-3 border-bottom"
                        style="border-color: rgba(255,255,255,0.08) !important;">
                        <div>
                            <span class="badge rounded-pill mb-1" style="background: rgba(255, 42, 133, 0.2); color: #ff7ab8;">
                                <i class="fa-solid fa-shield-halved me-1"></i> KEAMANAN SALDO AKUN
                            </span>
                            <h5 class="fw-bold text-white mb-0">PIN Transaksi (6 Digit)</h5>
                        </div>
                        @if ($userHasPin)
                            <span class="badge rounded-pill px-3 py-2" style="background: rgba(25, 135, 84, 0.2); color: #75b798; border: 1px solid rgba(25, 135, 84, 0.4);">
                                <i class="fa-solid fa-circle-check me-1"></i> PIN AKTIF
                            </span>
                        @else
                            <span class="badge rounded-pill px-3 py-2" style="background: rgba(255, 193, 7, 0.2); color: #ffda6a; border: 1px solid rgba(255, 193, 7, 0.45);">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> WAJIB DIATUR
                            </span>
                        @endif
                    </div>

                    @if ($errors->has('pin') || $errors->has('current_password'))
                        <div class="alert alert-danger py-2 px-3 small rounded-3 border-0 mb-3"
                            style="background: rgba(220, 53, 69, 0.2); color: #ea868f;">
                            <i class="fa-solid fa-circle-exclamation me-1"></i>
                            {{ $errors->first('current_password') ?: $errors->first('pin') }}
                        </div>
                    @endif

                    <p class="small text-muted mb-3">
                        @if ($userHasPin)
                            PIN 6 digit digunakan untuk mengonfirmasi setiap pembayaran menggunakan <strong class="text-white">Saldo Akun</strong>. Masukkan password akun Anda untuk mengubah PIN.
                        @else
                            Anda <strong class="text-warning">wajib mengatur PIN 6 digit</strong> terlebih dahulu agar dapat melakukan pembayaran menggunakan <strong class="text-white">Saldo Akun</strong>.
                        @endif
                    </p>

                    <form method="POST" action="{{ route('user.pin.save') }}">
                        @csrf
                        <div class="row g-2 align-items-end">
                            @if ($userHasPin)
                                <div class="col-md-4">
                                    <label class="form-label small text-muted mb-1">Password Akun</label>
                                    <input type="password" name="current_password" class="form-control form-control-sm"
                                        placeholder="Password saat ini" required>
                                </div>
                            @endif
                            <div class="{{ $userHasPin ? 'col-md-3' : 'col-md-4' }}">
                                <label class="form-label small text-muted mb-1">{{ $userHasPin ? 'PIN Baru (6 Digit)' : 'PIN Transaksi (6 Digit)' }}</label>
                                <input type="password" name="pin" class="form-control form-control-sm"
                                    inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6"
                                    placeholder="••••••" autocomplete="new-password" required>
                            </div>
                            <div class="{{ $userHasPin ? 'col-md-3' : 'col-md-4' }}">
                                <label class="form-label small text-muted mb-1">Konfirmasi PIN</label>
                                <input type="password" name="pin_confirmation" class="form-control form-control-sm"
                                    inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6"
                                    placeholder="••••••" autocomplete="new-password" required>
                            </div>
                            <div class="{{ $userHasPin ? 'col-md-2' : 'col-md-4' }}">
                                <button type="submit" class="btn btn-primary btn-sm w-100 py-2">
                                    <i class="fa-solid fa-lock me-1"></i> {{ $userHasPin ? 'Ubah PIN' : 'Simpan PIN' }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Referral & Commission Overview -->
                <div class="cyber-step-card p-3 p-md-4 mb-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3 pb-3 border-bottom"
                        style="border-color: rgba(255,255,255,0.08) !important;">
                        <div>
                            <span class="badge rounded-pill mb-1" style="background: rgba(255, 42, 133, 0.2); color: #ff7ab8;">
                                <i class="fa-solid fa-share-nodes me-1"></i> PROGRAM REFERRAL
                            </span>
                            <h5 class="fw-bold text-white mb-0">Ringkasan Komisi & Kode Referral</h5>
                        </div>
                        <a href="{{ route('user.referral') }}" class="btn btn-primary btn-sm rounded-pill px-4">
                            <i class="fa-solid fa-money-bill-transfer me-1"></i> Kelola & Tarik Komisi
                        </a>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <div class="p-3 rounded-3 h-100" style="background: rgba(25, 135, 84, 0.12); border: 1px solid rgba(25, 135, 84, 0.35);">
                                <small class="text-muted d-block mb-1">Komisi Available (Siap Ditarik)</small>
                                <h4 class="fw-bold text-success font-cyber mb-0">{{ rupiah($referralSummary['available'] ?? 0) }}</h4>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 rounded-3 h-100" style="background: rgba(255, 193, 7, 0.1); border: 1px solid rgba(255, 193, 7, 0.3);">
                                <small class="text-muted d-block mb-1">Komisi Pending (Menunggu Selesai)</small>
                                <h4 class="fw-bold text-warning font-cyber mb-0">{{ rupiah($referralSummary['pending'] ?? 0) }}</h4>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label small text-muted mb-1">Kode Referral Unik Anda</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control fw-bold text-pink-light font-cyber" id="dashboardRefCode"
                                    value="{{ auth()->user()->referral_code }}" readonly>
                                <button type="button" class="btn btn-outline-danger" onclick="copyReferralText('dashboardRefCode')">
                                    <i class="fa-regular fa-copy"></i> Salin
                                </button>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small text-muted mb-1">Link Referral Anda</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control text-light" id="dashboardRefLink"
                                    value="{{ $referralLink }}" readonly>
                                <button type="button" class="btn btn-primary" onclick="copyReferralText('dashboardRefLink')">
                                    <i class="fa-regular fa-copy"></i> Salin Link
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search Filter Bar -->
                <div class="cyber-step-card p-3 mb-4">
                    <form action="/dashboard" method="GET">
                        <div class="row g-2 align-items-center">
                            <div class="col-9 col-sm-10">
                                <input type="text" name="search" value="{{ request('search') }}" class="form-control"
                                    placeholder="Cari layanan game atau voucher...">
                            </div>
                            <div class="col-3 col-sm-2">
                                <button type="submit" class="btn btn-primary w-100 py-2">Cari</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Quick Game Order Grid -->
                <div class="row g-2 g-md-3">
                    @foreach ($services as $game)
                        <div class="col-md-3 col-4">
                            <a href="{{ url('/order/' . $game->slug) }}" class="text-decoration-none d-block h-100">
                                <div class="card border-0 shadow-sm card-new cyber-game-card">
                                    <div class="game-thumb-wrap">
                                        <img src="{{ $game->image }}" class="img-fluid" alt="{{ $game->name }}">
                                    </div>
                                    <div class="game-card-body">
                                        <p class="game-title">{{ $game->name }}</p>
                                        <p class="game-sub">{{ $game->products?->first()?->name }}</p>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>

                <div class="d-flex justify-content-center mt-4">
                    {{ $services->links() }}
                </div>
            </div>

            <!-- Right Column: Updates & Information Feed -->
            <div class="col-lg-4">
                <div class="cyber-step-card">
                    <div class="cyber-step-header">
                        <div class="cyber-step-title-group">
                            <span class="cyber-step-number"><i class="fa fa-bell"></i></span>
                            <h5 class="cyber-step-title mb-0">Informasi & Updates</h5>
                        </div>
                    </div>
                    <div class="card-body p-3" style="max-height: 540px; overflow-y: auto;">
                        @foreach (\App\Models\Posts::orderBy('id', 'desc')->get() as $po)
                            @if ($po->type == 'page')
                                @continue
                            @endif

                            <div class="p-3 rounded-3 mb-2" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06);">
                                @if ($po->type == 'info')
                                    <span class="badge rounded-pill bg-primary mb-2">Information</span>
                                    <div class="small text-light">{!! $po->content !!}</div>
                                @endif

                                @if ($po->type == 'post')
                                    <span class="badge rounded-pill mb-2" style="background: rgba(255,42,133,0.18); color:#ff7ab8;">Article</span>
                                    <a href="{{ url('/p/' . $po->slug) }}" class="text-decoration-none">
                                        <h6 class="fw-bold text-white mb-1">{{ $po->title }}</h6>
                                    </a>
                                    <p class="small text-muted mb-0">{!! substr(strip_tags($po->content), 0, 100) !!} ...</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        function copyReferralText(inputId) {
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
