<!DOCTYPE html>
<html dir="ltr" lang="id" data-bs-theme="dark">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex,nofollow" />
    <title>Dashboard - {{ strtoupper(auth()->user()->level) }}</title>

    @php
        $webSetting = \App\Models\Settings::first();
    @endphp
    @if ($webSetting && $webSetting->web_icon)
        <link rel="shortcut icon" href="{{ asset('assets/' . $webSetting->web_icon) }}" />
    @else
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/backend/plugins/images/favicon.png') }}" />
    @endif

    <!-- Chartist CSS -->
    <link href="{{ asset('assets/backend/plugins/bower_components/chartist/dist/chartist.min.css') }}" rel="stylesheet" />
    <!-- Backend Core CSS -->
    <link href="{{ asset('assets/backend/css/style.min.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/backend/css/style.css') }}" rel="stylesheet" />
    <link href="https://cdn.datatables.net/1.13.1/css/dataTables.bootstrap5.min.css" rel="stylesheet" />
    <!-- FontAwesome -->
    <script src="https://kit.fontawesome.com/7ac3fca741.js" crossorigin="anonymous"></script>

    <!-- Black & Pink Dark Cyber Theme -->
    <link rel="stylesheet" href="{{ asset('assets/frontend/style.css') }}?v=2.1">
    <link rel="stylesheet" href="{{ asset('assets/frontend/custom.css') }}?v=2.1">

    <style>
        html,
        body,
        #main-wrapper {
            padding-bottom: 0 !important;
            background: #08080c !important;
            background-color: #08080c !important;
            color: #f4f4f8 !important;
        }

        .preloader {
            background: rgba(8, 8, 12, 0.95) !important;
        }

        /* Force Dark Cyber Topbar & Navbar Header (Overrides skin5 / skin6) */
        .topbar,
        .topbar .top-navbar,
        .topbar .navbar-header,
        .topbar .navbar-collapse,
        #main-wrapper .topbar,
        #main-wrapper .topbar .top-navbar,
        #main-wrapper .topbar .top-navbar .navbar-header,
        #main-wrapper .topbar .navbar-collapse,
        #main-wrapper[data-layout="vertical"] .topbar[data-navbarbg="skin5"],
        #main-wrapper[data-layout="vertical"] .topbar .navbar-collapse[data-navbarbg="skin5"],
        #main-wrapper[data-layout="vertical"] .topbar .top-navbar .navbar-header[data-logobg="skin5"],
        #main-wrapper[data-layout="vertical"] .topbar[data-navbarbg="skin6"],
        #main-wrapper[data-layout="vertical"] .topbar .navbar-collapse[data-navbarbg="skin6"],
        #main-wrapper[data-layout="vertical"] .topbar .top-navbar .navbar-header[data-logobg="skin6"],
        #main-wrapper[data-layout="horizontal"] .topbar[data-navbarbg="skin5"],
        #main-wrapper[data-layout="horizontal"] .topbar .navbar-collapse[data-navbarbg="skin5"],
        #main-wrapper[data-layout="horizontal"] .topbar .top-navbar .navbar-header[data-logobg="skin5"],
        #main-wrapper[data-layout="horizontal"] .topbar[data-navbarbg="skin6"],
        #main-wrapper[data-layout="horizontal"] .topbar .navbar-collapse[data-navbarbg="skin6"],
        #main-wrapper[data-layout="horizontal"] .topbar .top-navbar .navbar-header[data-logobg="skin6"] {
            background: #0b0b12 !important;
            background-color: #0b0b12 !important;
        }

        .topbar {
            border-bottom: 1px solid rgba(255, 42, 133, 0.25) !important;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.65) !important;
        }

        .topbar .top-navbar .navbar-header {
            border-right: 1px solid rgba(255, 42, 133, 0.2) !important;
        }

        /* Force Dark Cyber Left Sidebar & UL Menu (Overrides skin5 / skin6 #fff) */
        .left-sidebar,
        .scroll-sidebar,
        .sidebar-nav,
        .sidebar-nav ul,
        #sidebarnav,
        #main-wrapper .left-sidebar,
        #main-wrapper .left-sidebar .scroll-sidebar,
        #main-wrapper .left-sidebar .sidebar-nav,
        #main-wrapper .left-sidebar .sidebar-nav ul,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin5"],
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin5"] .sidebar-nav ul,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin6"],
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin6"] .sidebar-nav ul,
        #main-wrapper[data-layout="horizontal"] .left-sidebar[data-sidebarbg="skin5"],
        #main-wrapper[data-layout="horizontal"] .left-sidebar[data-sidebarbg="skin5"] .sidebar-nav ul,
        #main-wrapper[data-layout="horizontal"] .left-sidebar[data-sidebarbg="skin6"],
        #main-wrapper[data-layout="horizontal"] .left-sidebar[data-sidebarbg="skin6"] .sidebar-nav ul {
            background: #0d0d15 !important;
            background-color: #0d0d15 !important;
        }

        .left-sidebar {
            border-right: 1px solid rgba(255, 42, 133, 0.22) !important;
            box-shadow: 6px 0 28px rgba(0, 0, 0, 0.7) !important;
        }

        /* Sidebar Menu Items & Icons */
        #main-wrapper .left-sidebar .sidebar-nav ul .sidebar-item,
        .sidebar-nav ul .sidebar-item {
            width: 100% !important;
            background: transparent !important;
        }

        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin6"] .sidebar-nav ul .sidebar-item .sidebar-link,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin5"] .sidebar-nav ul .sidebar-item .sidebar-link,
        #main-wrapper .left-sidebar .sidebar-nav ul .sidebar-item .sidebar-link,
        .sidebar-nav ul .sidebar-item .sidebar-link {
            color: #c5c5d8 !important;
            background: transparent !important;
            border-radius: 12px !important;
            border-left: none !important;
            margin: 3px 10px !important;
            padding: 11px 14px !important;
            font-weight: 600 !important;
            font-size: 0.9rem !important;
            transition: all 0.22s ease !important;
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
        }

        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin6"] .sidebar-nav ul .sidebar-item .sidebar-link i,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin5"] .sidebar-nav ul .sidebar-item .sidebar-link i,
        #main-wrapper .left-sidebar .sidebar-nav ul .sidebar-item .sidebar-link i,
        .sidebar-nav ul .sidebar-item .sidebar-link i {
            color: #ff2a85 !important;
            font-size: 1rem !important;
            width: 22px !important;
            text-align: center !important;
            transition: all 0.22s ease !important;
        }

        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin6"] .sidebar-nav .has-arrow::after,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin5"] .sidebar-nav .has-arrow::after,
        .sidebar-nav .has-arrow::after {
            border-color: #ff2a85 !important;
        }

        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin6"] .sidebar-nav ul .sidebar-item .sidebar-link:hover,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin5"] .sidebar-nav ul .sidebar-item .sidebar-link:hover,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin6"] .sidebar-nav ul .sidebar-item.selected > .sidebar-link,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin5"] .sidebar-nav ul .sidebar-item.selected > .sidebar-link,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin6"] .sidebar-nav ul .sidebar-item .sidebar-link.active,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin5"] .sidebar-nav ul .sidebar-item .sidebar-link.active,
        .sidebar-nav ul .sidebar-item .sidebar-link:hover,
        .sidebar-nav ul .sidebar-item.selected > .sidebar-link,
        .sidebar-nav ul .sidebar-item .sidebar-link.active {
            background: linear-gradient(135deg, rgba(255, 42, 133, 0.22) 0%, rgba(255, 42, 133, 0.06) 100%) !important;
            color: #ffffff !important;
            box-shadow: inset 0 0 0 1px rgba(255, 42, 133, 0.4) !important;
            border-left: none !important;
        }

        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin6"] .sidebar-nav ul .sidebar-item .sidebar-link:hover i,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin6"] .sidebar-nav ul .sidebar-item.selected > .sidebar-link i,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin6"] .sidebar-nav ul .sidebar-item .sidebar-link.active i,
        .sidebar-nav ul .sidebar-item .sidebar-link:hover i,
        .sidebar-nav ul .sidebar-item.selected > .sidebar-link i,
        .sidebar-nav ul .sidebar-item .sidebar-link.active i {
            color: #ff7ab8 !important;
            filter: drop-shadow(0 0 6px rgba(255, 42, 133, 0.65));
        }

        #main-wrapper .left-sidebar .sidebar-nav .first-level,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin6"] .sidebar-nav ul.first-level,
        #main-wrapper[data-layout="vertical"] .left-sidebar[data-sidebarbg="skin5"] .sidebar-nav ul.first-level,
        .sidebar-nav .first-level {
            background: rgba(0, 0, 0, 0.35) !important;
            background-color: rgba(0, 0, 0, 0.35) !important;
            border-radius: 12px !important;
            margin: 2px 10px 6px !important;
            padding: 4px 0 !important;
        }

        #main-wrapper .left-sidebar .sidebar-nav .first-level .sidebar-item .sidebar-link,
        .sidebar-nav .first-level .sidebar-item .sidebar-link {
            margin: 2px 6px !important;
            padding: 8px 14px !important;
            font-size: 0.84rem !important;
        }

        /* Page Wrapper & Boxes */
        .page-wrapper {
            background-color: #08080c !important;
            background-image:
                radial-gradient(circle at 18% 12%, rgba(255, 42, 133, 0.08) 0%, transparent 38%),
                radial-gradient(circle at 85% 80%, rgba(255, 0, 128, 0.06) 0%, transparent 40%) !important;
            min-height: calc(100vh - 64px);
            color: #f4f4f8 !important;
        }

        .white-box {
            background: #13131d !important;
            background-color: #13131d !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            border-radius: 16px !important;
            color: #f4f4f8 !important;
            box-shadow: 0 8px 28px rgba(0, 0, 0, 0.45);
            padding: 1.5rem;
        }

        .white-box .box-title {
            color: #ffffff !important;
            font-weight: 700;
        }

        .footer {
            background: #090910 !important;
            background-color: #090910 !important;
            border-top: 1px solid rgba(255, 42, 133, 0.16) !important;
            color: #9898b0 !important;
        }

        /* Dropdown Menu Dark Cyber */
        .dropdown-menu {
            background-color: #161624 !important;
            border: 1px solid rgba(255, 42, 133, 0.3) !important;
            border-radius: 14px !important;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.75);
            padding: 0.5rem;
        }

        .dropdown-item {
            color: #e4e4f0 !important;
            border-radius: 8px;
            padding: 0.45rem 0.85rem;
            font-size: 0.86rem;
            transition: all 0.2s ease;
        }

        .dropdown-item:hover {
            background-color: rgba(255, 42, 133, 0.18) !important;
            color: #ffffff !important;
        }

        pre {
            background: #0d0d15;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 8px 12px;
            color: #ff7ab8;
            margin-bottom: 0;
            font-size: 0.8rem;
        }

        code {
            color: #ff7ab8 !important;
            background: rgba(255, 42, 133, 0.12);
            padding: 3px 8px;
            border-radius: 6px;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            color: #d8d8e8;
            font-weight: 600;
            font-size: 0.86rem;
            margin-bottom: 0.4rem;
        }
    </style>
</head>

<body>
    <div class="preloader">
        <div class="lds-ripple">
            <div class="lds-pos"></div>
            <div class="lds-pos"></div>
        </div>
    </div>

    <div id="main-wrapper" data-layout="vertical" data-navbarbg="skin5" data-sidebartype="full"
        data-sidebar-position="absolute" data-header-position="absolute" data-boxed-layout="full">

        <!-- Topbar Header -->
        <header class="topbar" data-navbarbg="skin5">
            <nav class="navbar top-navbar navbar-expand-md navbar-dark">
                <div class="navbar-header d-flex align-items-center justify-content-between px-3" data-logobg="skin5">
                    <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="{{ url('/') }}">
                        @if ($webSetting && $webSetting->web_icon)
                            <img src="{{ asset('assets/' . $webSetting->web_icon) }}" style="height: 36px; border-radius: 8px;" alt="Logo">
                        @endif
                        <span class="font-cyber fw-bold text-white fs-5 logo-text">
                            {{ $webSetting?->web_name ?? 'XCASH' }}<span class="text-pink">.</span>
                        </span>
                    </a>
                    <a class="nav-toggler waves-effect waves-light text-white d-block d-md-none" href="javascript:void(0)">
                        <i class="fa-solid fa-bars"></i>
                    </a>
                </div>

                <div class="navbar-collapse collapse" id="navbarSupportedContent" data-navbarbg="skin5">
                    <div class="d-none d-md-flex align-items-center ps-3">
                        <span class="badge rounded-pill px-3 py-1" style="background: rgba(255, 42, 133, 0.16); color: #ff7ab8; border: 1px solid rgba(255, 42, 133, 0.3);">
                            <i class="fa-solid fa-shield-halved me-1"></i> {{ strtoupper(auth()->user()->level) }} PANEL
                        </span>
                        <a href="{{ url('/') }}" class="btn btn-sm btn-outline-danger rounded-pill ms-2 px-3 py-1">
                            <i class="fa-solid fa-arrow-up-right-from-square text-pink me-1"></i> Lihat Website
                        </a>
                    </div>

                    <ul class="navbar-nav ms-auto d-flex align-items-center pe-3">
                        <li class="nav-item dropdown">
                            <a class="profile-pic d-flex align-items-center gap-2 text-decoration-none" role="button"
                                id="navbarDropdown" data-bs-toggle="dropdown" aria-expanded="false" href="#">
                                <img src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name) }}&background=ff2a85&color=fff"
                                    alt="user-img" width="36" class="rounded-circle" style="border: 2px solid #ff2a85;" />
                                <span class="text-white fw-semibold small">{{ auth()->user()->name }}</span>
                                <i class="fa-solid fa-chevron-down fa-2xs text-pink"></i>
                            </a>

                            <ul class="dropdown-menu dropdown-menu-end p-2 mt-2" aria-labelledby="navbarDropdown" style="min-width: 200px;">
                                <li>
                                    <a class="dropdown-item py-2" href="#" data-bs-toggle="modal" data-bs-target="#propile">
                                        <i class="fas fa-user text-pink me-2"></i> Profil & Keamanan
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2" href="{{ url('/') }}">
                                        <i class="fas fa-globe text-pink me-2"></i> Halaman Utama
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.08);">
                                </li>
                                <li>
                                    <a class="btn btn-primary btn-sm text-white w-100" href="{{ route('logout') }}">
                                        <i class="fa-solid fa-right-from-bracket me-1"></i> Logout
                                    </a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>
        </header>

        <!-- User Profile Modal -->
        <div class="modal fade" id="propile" tabindex="-1" aria-labelledby="propile" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold text-white">
                            <i class="fa-solid fa-user-astronaut text-pink me-2"></i>Profil Pengguna
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-4">
                            <div class="col-md-4 text-center">
                                <div class="p-4 rounded-4" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,42,133,0.25);">
                                    <img src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name) }}&background=ff2a85&color=fff&size=128"
                                        alt="Avatar" class="img-fluid rounded-circle mb-3" style="width: 96px; border: 3px solid #ff2a85;">
                                    <h6 class="fw-bold text-white mb-1">{{ auth()->user()->name }}</h6>
                                    <span class="badge rounded-pill bg-primary px-3">{{ strtoupper(auth()->user()->level) }}</span>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="row g-2 mb-3">
                                    <div class="col-sm-6">
                                        <label class="form-label small text-muted mb-1">Username</label>
                                        <input type="text" name="username" class="form-control" value="{{ auth()->user()->name }}" disabled>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small text-muted mb-1">Email</label>
                                        <input type="email" name="email" class="form-control" value="{{ auth()->user()->email }}" disabled>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small text-muted mb-1">Nomor WhatsApp</label>
                                        <input type="text" name="phone" class="form-control" value="{{ auth()->user()->phone }}" disabled>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small text-muted mb-1">Saldo Akun</label>
                                        <input type="text" name="balance" class="form-control fw-bold text-pink-light" value="{{ rupiah(auth()->user()->balance) }}" disabled>
                                    </div>
                                </div>

                                @if (auth()->user()->level == 'reseller' || auth()->user()->level == 'admin')
                                    <div class="mb-3">
                                        <label class="form-label small text-muted mb-1">API KEY</label>
                                        <div class="input-group">
                                            <input type="text" name="apikey" class="form-control" value="{{ auth()->user()->apikey }}" disabled>
                                            <button class="btn btn-primary"><i class="fa fa-refresh"></i></button>
                                        </div>
                                    </div>
                                @endif

                                <hr style="border-color: rgba(255,255,255,0.08);">
                                <h6 class="fw-bold text-white mb-3"><i class="fa-solid fa-key text-pink me-2"></i>Ubah Password</h6>
                                <form method="post" action="/auth/changepass">
                                    @csrf
                                    <div class="mb-2">
                                        <label for="old_password" class="form-label small text-muted mb-1">Password Lama</label>
                                        <input type="password" name="old_password" class="form-control">
                                    </div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-sm-6">
                                            <label for="new_password" class="form-label small text-muted mb-1">Password Baru</label>
                                            <input type="password" name="new_password" class="form-control">
                                        </div>
                                        <div class="col-sm-6">
                                            <label for="new_password2" class="form-label small text-muted mb-1">Ulangi Password Baru</label>
                                            <input type="password" name="new_password2" class="form-control">
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">Simpan Password Baru</button>
                                </form>

                                <hr style="border-color: rgba(255,255,255,0.08);">
                                <h6 class="fw-bold text-white mb-2">
                                    <i class="fa-solid fa-shield-halved text-pink me-2"></i>PIN Transaksi Saldo Akun
                                    @if (auth()->user()->hasPin())
                                        <span class="badge rounded-pill ms-1" style="background: rgba(25,135,84,0.2); color:#75b798; font-size:0.7rem;">AKTIF</span>
                                    @else
                                        <span class="badge rounded-pill ms-1" style="background: rgba(255,193,7,0.2); color:#ffda6a; font-size:0.7rem;">BELUM DIATUR</span>
                                    @endif
                                </h6>
                                <form method="post" action="{{ route('user.pin.save') }}">
                                    @csrf
                                    @if (auth()->user()->hasPin())
                                        <div class="mb-2">
                                            <label class="form-label small text-muted mb-1">Password Akun</label>
                                            <input type="password" name="current_password" class="form-control" placeholder="Masukkan password akun" required>
                                        </div>
                                    @endif
                                    <div class="row g-2 mb-3">
                                        <div class="col-sm-6">
                                            <label class="form-label small text-muted mb-1">PIN Baru (6 Digit)</label>
                                            <input type="password" name="pin" class="form-control" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" placeholder="••••••" autocomplete="new-password" required>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label small text-muted mb-1">Konfirmasi PIN</label>
                                            <input type="password" name="pin_confirmation" class="form-control" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" placeholder="••••••" autocomplete="new-password" required>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">
                                        {{ auth()->user()->hasPin() ? 'Perbarui PIN Transaksi' : 'Simpan PIN Transaksi' }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-danger btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        @if (auth()->check() && !auth()->user()->hasPin() && !request()->is('adminpanel*'))
            <!-- Forced PIN Setup Modal (Required before using Saldo Akun) -->
            <div class="modal fade" id="forcePinSetupModal" tabindex="-1" aria-labelledby="forcePinSetupModalLabel"
                aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="border: 1px solid rgba(255, 42, 133, 0.45); background: #13131d;">
                        <div class="modal-header border-bottom" style="border-color: rgba(255,255,255,0.08) !important;">
                            <h5 class="modal-title fw-bold text-white" id="forcePinSetupModalLabel">
                                <i class="fa-solid fa-shield-halved text-pink me-2"></i>Atur PIN Transaksi Anda
                            </h5>
                        </div>
                        <form method="POST" action="{{ route('user.pin.save') }}">
                            @csrf
                            <div class="modal-body p-4">
                                <div class="p-3 rounded-3 mb-3 small" style="background: rgba(255, 193, 7, 0.12); border: 1px solid rgba(255, 193, 7, 0.35); color: #ffda6a;">
                                    <i class="fa-solid fa-lock me-1"></i>
                                    Demi keamanan akun Anda, silakan atur <strong>PIN 6 digit</strong> terlebih dahulu. PIN ini akan diminta setiap kali Anda melakukan pembayaran menggunakan <strong>Saldo Akun</strong>.
                                </div>

                                @if ($errors->has('pin'))
                                    <div class="alert alert-danger py-2 px-3 small rounded-3 border-0 mb-3"
                                        style="background: rgba(220, 53, 69, 0.2); color: #ea868f;">
                                        <i class="fa-solid fa-circle-exclamation me-1"></i>{{ $errors->first('pin') }}
                                    </div>
                                @endif

                                <div class="mb-3">
                                    <label for="force_pin" class="form-label small text-light fw-semibold">PIN Baru (6 Digit Angka)</label>
                                    <input type="password" id="force_pin" name="pin" class="form-control text-center fw-bold fs-5"
                                        style="letter-spacing: 0.45em;" inputmode="numeric" pattern="[0-9]{6}"
                                        maxlength="6" minlength="6" placeholder="••••••" autocomplete="new-password" required>
                                </div>
                                <div class="mb-2">
                                    <label for="force_pin_confirmation" class="form-label small text-light fw-semibold">Ulangi PIN (6 Digit Angka)</label>
                                    <input type="password" id="force_pin_confirmation" name="pin_confirmation" class="form-control text-center fw-bold fs-5"
                                        style="letter-spacing: 0.45em;" inputmode="numeric" pattern="[0-9]{6}"
                                        maxlength="6" minlength="6" placeholder="••••••" autocomplete="new-password" required>
                                </div>
                            </div>
                            <div class="modal-footer border-top d-flex justify-content-between" style="border-color: rgba(255,255,255,0.08) !important;">
                                <a href="{{ route('logout') }}" class="btn btn-outline-secondary btn-sm">
                                    <i class="fa-solid fa-right-from-bracket me-1"></i> Logout
                                </a>
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="fa-solid fa-check me-1"></i> Simpan PIN &amp; Lanjutkan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
