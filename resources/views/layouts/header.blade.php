<!doctype html>
<html lang="id" data-bs-theme="dark">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $webSetting = \App\Models\Settings::first();
    @endphp
    @if ($webSetting && $webSetting->web_title != null)
        @if (Request::is('order/*'))
            <title>{{ \App\Models\Services::where('slug', Request::segment(2))->first()?->name }} | {{ $webSetting->web_title }}</title>
        @else
            <title>{{ $webSetting->web_title }}</title>
        @endif
    @else
        <title>Game Store - Top Up Game Instant</title>
    @endif

    <link href="{{ asset('assets/frontend/css/bootstrap.min.css') }}" rel="stylesheet">
    @if ($webSetting && $webSetting->web_icon)
        <link rel="shortcut icon" href="{{ asset('assets/' . $webSetting->web_icon) }}">
    @endif
    <link href="https://cdn.datatables.net/1.13.1/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- Custom Cyber Styles -->
    <link rel="stylesheet" href="{{ asset('assets/frontend/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/frontend/custom.css') }}">

    @yield('css')

    <style type="text/css">
        .preloader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 9999;
            background: rgba(8, 8, 12, 0.92);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .loading {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }

        .cyber-spinner {
            width: 48px;
            height: 48px;
            border: 3px solid rgba(255, 42, 133, 0.2);
            border-top-color: #ff2a85;
            border-radius: 50%;
            animation: cyberSpin 0.8s linear infinite;
            box-shadow: 0 0 20px rgba(255, 42, 133, 0.35);
        }

        @keyframes cyberSpin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body>
    <!-- Top Cyber Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top cyber-navbar">
        <div class="container">
            <a class="navbar-brand-cyber" href="{{ url('/') }}">
                @if ($webSetting && $webSetting->web_icon)
                    <img src="{{ asset('assets/' . $webSetting->web_icon) }}" alt="Logo">
                @endif
                <span class="d-none d-sm-inline font-cyber text-white">
                    {{ $webSetting?->web_name ?? 'XCASH' }}<span class="text-pink">.</span>
                </span>
            </a>

            <div class="d-none d-lg-flex align-items-center ms-4">
                <ul class="navbar-nav gap-1">
                    <li class="nav-item">
                        <a href="{{ url('/') }}" class="nav-link navx {{ Request::is('/') ? 'active' : '' }}">
                            <i class="fa-solid fa-gamepad"></i> Beranda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ url('/cek-pesanan') }}" class="nav-link navx {{ Request::is('cek-pesanan*') ? 'active' : '' }}">
                            <i class="fa-solid fa-magnifying-glass-dollar"></i> Cek Pesanan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ url('/daftar-harga') }}" class="nav-link navx {{ Request::is('daftar-harga*') ? 'active' : '' }}">
                            <i class="fa-solid fa-tags"></i> Daftar Harga
                        </a>
                    </li>
                    <li class="nav-item">
                        @if (!Request::is('/'))
                            <a href="{{ url('/#lainnya') }}" class="nav-link navx">
                                <i class="fa-solid fa-tv"></i> Streaming
                            </a>
                        @else
                            <a href="#lainnya" data-bs-toggle="collapse" data-bs-target="#lainnya" class="nav-link navx">
                                <i class="fa-solid fa-tv"></i> Streaming
                            </a>
                        @endif
                    </li>
                </ul>
            </div>

            <div class="ms-auto d-flex align-items-center gap-2">
                <!-- Search Trigger -->
                <button type="button" class="cyber-search-trigger" data-bs-target="#searchModal" data-bs-toggle="modal">
                    <i class="fa-solid fa-magnifying-glass text-pink"></i>
                    <span class="d-none d-md-inline">Cari game favoritmu...</span>
                    <span class="d-inline d-md-none">Cari</span>
                </button>

                @if (auth()->check())
                    <a href="{{ url('/dashboard') }}" class="btn btn-sm btn-primary rounded-pill px-3 py-2 d-inline-flex align-items-center gap-2">
                        <i class="fa-solid fa-user-astronaut"></i>
                        <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                    </a>
                @else
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-danger rounded-pill px-3 py-2 dropdown-toggle d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-right-to-bracket text-pink"></i>
                            <span class="d-none d-sm-inline">Masuk</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end mt-2 p-2" style="background:#13131d; border:1px solid rgba(255,42,133,0.3); border-radius:14px; min-width:190px;">
                            <li>
                                <a class="dropdown-item rounded-3 py-2 text-white" href="{{ url('/auth/login') }}">
                                    <i class="fa-solid fa-right-to-bracket text-pink me-2"></i> Masuk Akun
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item rounded-3 py-2 text-white" href="{{ url('/auth/register') }}">
                                    <i class="fa-solid fa-user-plus text-pink me-2"></i> Daftar Member
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </nav>
    <!-- End Top Cyber Navbar -->

    <!-- Mobile Bottom Navigation -->
    <div class="cyber-bottom-nav d-block d-lg-none">
        <ul class="nav">
            <li class="nav-item">
                <a class="nav-link {{ Request::is('/') ? 'active' : '' }}" href="{{ url('/') }}">
                    <i class="fa-solid fa-gamepad"></i>
                    <span>Game</span>
                </a>
            </li>
            <li class="nav-item">
                @if (!Request::is('/'))
                    <a class="nav-link" href="{{ url('/#lainnya') }}">
                        <i class="fa-solid fa-tv"></i>
                        <span>Streaming</span>
                    </a>
                @else
                    <a class="nav-link" href="#lainnya" data-bs-toggle="collapse" data-bs-target="#lainnya">
                        <i class="fa-solid fa-tv"></i>
                        <span>Streaming</span>
                    </a>
                @endif
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('cek-pesanan*') ? 'active' : '' }}" href="{{ url('/cek-pesanan') }}">
                    <i class="fa-solid fa-receipt"></i>
                    <span>Pesanan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('daftar-harga*') ? 'active' : '' }}" href="{{ url('/daftar-harga') }}">
                    <i class="fa-solid fa-tags"></i>
                    <span>Harga</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#searchModal">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <span>Cari</span>
                </a>
            </li>
        </ul>
    </div>
    <!-- End Mobile Bottom Navigation -->

    <!-- Search Modal -->
    <div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="searchModalLabel">
                        <i class="fa-solid fa-magnifying-glass text-pink"></i> Cari Game & Layanan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="input-group mb-3">
                        <span class="input-group-text"><i class="fa-solid fa-gamepad"></i></span>
                        <input type="text" class="form-control" id="search" onkeyup="search()" onchange="search()"
                            placeholder="Ketik nama game (cth: Mobile Legends, Valorant, Free Fire)..." autocomplete="off">
                        <button type="button" onclick="search()" class="btn btn-primary px-4">Cari</button>
                    </div>
                    <div id="search-result" class="mt-2" style="max-height: 360px; overflow-y: auto;">
                        <div class="text-center py-4 text-muted small">
                            <i class="fa-solid fa-sparkles text-pink mb-2 fs-4 d-block"></i>
                            Ketik kata kunci untuk menemukan game atau voucher favoritmu
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End Search Modal -->

    <!-- Preloader -->
    <div class="preloader">
        <div class="loading">
            <div class="cyber-spinner" role="status"></div>
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>
