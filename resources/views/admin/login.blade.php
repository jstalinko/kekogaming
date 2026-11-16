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
        <title>Login | {{ $webSetting->web_title }}</title>
    @else
        <title>Login | Game Store</title>
    @endif

    @if ($webSetting && $webSetting->web_icon)
        <link rel="shortcut icon" href="{{ asset('assets/' . $webSetting->web_icon) }}" />
    @else
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/backend/plugins/images/favicon.png') }}" />
    @endif

    <link href="{{ asset('assets/frontend/css/bootstrap.min.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('assets/frontend/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/frontend/custom.css') }}">
    <script src="https://kit.fontawesome.com/7ac3fca741.js" crossorigin="anonymous"></script>
</head>

<body class="d-flex align-items-center justify-content-center min-vh-100 py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-4 col-md-6 col-sm-11">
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
                            <span class="cyber-step-number"><i class="fa-solid fa-right-to-bracket"></i></span>
                            <div>
                                <h5 class="cyber-step-title">Masuk Akun</h5>
                                <small class="text-muted" style="font-size: 0.76rem;">Login ke dashboard {{ $webSetting?->web_name ?? 'Game Store' }}</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <form action="{{ route('login') }}" method="post">
                            @csrf
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold text-light">Email</label>
                                <input type="text" name="email" id="email" class="form-control" placeholder="nama@email.com" required>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label small fw-semibold text-light">Password</label>
                                <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 py-2">
                                <i class="fa-solid fa-bolt me-1"></i> Masuk Sekarang
                            </button>
                        </form>
                        <div class="text-center mt-3 pt-3 border-top" style="border-color: rgba(255,255,255,0.08) !important;">
                            <small class="text-muted">Belum punya akun? <a href="{{ url('/auth/register') }}" class="text-pink fw-bold text-decoration-none">Daftar Member</a></small>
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
