<!DOCTYPE html>
<html dir="ltr" lang="id" data-bs-theme="dark">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex,nofollow" />
    @php
        $webSetting = \App\Models\Settings::first();
    @endphp
    @if ($webSetting && $webSetting->web_title != null)
        <title>Daftar Member | {{ $webSetting->web_title }}</title>
    @else
        <title>Daftar Member | Game Store</title>
    @endif

    @if ($webSetting && $webSetting->web_icon)
        <link rel="shortcut icon" href="{{ asset('assets/' . $webSetting->web_icon) }}" />
    @endif
    <link href="{{ asset('assets/frontend/css/bootstrap.min.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('assets/frontend/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/frontend/custom.css') }}">
    <script src="https://kit.fontawesome.com/7ac3fca741.js" crossorigin="anonymous"></script>
</head>

<body class="d-flex align-items-center justify-content-center min-vh-100 py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-7 col-sm-11">
                <div class="text-center mb-4">
                    <a href="{{ url('/') }}" class="text-decoration-none d-inline-flex align-items-center gap-2">
                        @if ($webSetting && $webSetting->web_icon)
                            <img src="{{ asset('assets/' . $webSetting->web_icon) }}" alt="Logo" style="height: 48px; border-radius: 12px;">
                        @endif
                        <span class="font-cyber fw-bold fs-3 text-white">{{ $webSetting?->web_name ?? 'XCASH' }}<span class="text-pink">.</span></span>
                    </a>
                </div>

                @if (session('error'))
                    <div class="alert alert-danger rounded-3 border-0 shadow-sm mb-3" style="background: rgba(220, 53, 69, 0.2); color: #ff8592;">
                        <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
                    </div>
                @endif

                <div class="cyber-step-card">
                    <div class="cyber-step-header">
                        <div class="cyber-step-title-group">
                            <span class="cyber-step-number"><i class="fa-solid fa-user-plus"></i></span>
                            <div>
                                <h5 class="cyber-step-title">Daftar Akun Baru</h5>
                                <small class="text-muted" style="font-size: 0.76rem;">Bergabung di {{ $webSetting?->web_name ?? 'Game Store' }} untuk transaksi lebih mudah</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('register') }}" method="post">
                            @csrf
                            <div class="mb-3">
                                <label for="name" class="form-label small fw-semibold text-light">Nama Lengkap</label>
                                <input type="text" name="name" id="name" class="form-control" placeholder="Masukkan nama lengkap" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold text-light">Alamat Email</label>
                                <input type="email" name="email" id="email" class="form-control" placeholder="nama@email.com" required>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-sm-6">
                                    <label for="password" class="form-label small fw-semibold text-light">Password</label>
                                    <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
                                </div>
                                <div class="col-sm-6">
                                    <label for="re_password" class="form-label small fw-semibold text-light">Ulangi Password</label>
                                    <input type="password" name="re_password" id="re_password" class="form-control" placeholder="••••••••" required>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label for="phone" class="form-label small fw-semibold text-light">Nomor WhatsApp</label>
                                <input type="tel" name="phone" placeholder="628xxxxxxxxxxx" id="phone" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 py-2">
                                <i class="fa-solid fa-rocket me-1"></i> Daftar Sekarang
                            </button>
                        </form>
                        <div class="text-center mt-3 pt-3 border-top" style="border-color: rgba(255,255,255,0.08) !important;">
                            <small class="text-muted">Sudah punya akun? <a href="{{ url('/auth/login') }}" class="text-pink fw-bold text-decoration-none">Masuk di sini</a></small>
                        </div>
                    </div>
                </div>

                <p class="text-center text-muted small mt-3 mb-0">&copy; {{ date('Y') }} {{ $webSetting?->web_name ?? 'Game Store' }}</p>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/backend/plugins/bower_components/jquery/dist/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/frontend/js/bootstrap.bundle.min.js') }}"></script>
</body>

</html>
