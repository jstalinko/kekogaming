@include('_lyt.header')

@if (auth()->user()->level == 'admin')
    @include('_lyt.sidebar')
@else
    @include('_lyt.sidebar-user')
@endif

<div class="page-wrapper">
    <div class="container-fluid py-4">
        @yield('content')
    </div>

    <footer class="footer text-center py-3">
        <span class="text-muted small">&copy; {{ date('Y') }} <strong class="text-white">{{ \App\Models\Settings::first()?->web_name ?? 'Game Store' }}</strong> &mdash; Cyber Control Panel</span>
    </footer>
</div>

@include('_lyt.footer')
