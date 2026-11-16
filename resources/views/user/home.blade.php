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
