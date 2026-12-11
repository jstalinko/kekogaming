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
    </style>

    <div class="container py-3">
        <div class="cyber-step-card">
            <div class="cyber-step-header">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa fa-shopping-cart"></i></span>
                    <div>
                        <h5 class="cyber-step-title">Riwayat Semua Pesanan</h5>
                        <small class="text-muted" style="font-size: 0.78rem;">Klik nomor invoice untuk melihat detail pembayaran</small>
                    </div>
                </div>
            </div>
            <div class="card-body p-3 p-md-4 table-responsive">
                <table class="table table-hover align-middle text-white">
                    <thead class="table-light">
                        <tr>
                            <th>INVOICE</th>
                            <th>Produk / Layanan</th>
                            <th>Data / Tujuan</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td>
                                    <a href="/payment/{{ $order->invoice }}" target="_blank" class="fw-bold font-cyber text-pink-light text-decoration-none">
                                        #{{ $order->invoice }} <i class="fa fa-external-link-alt ms-1 small"></i>
                                    </a>
                                </td>
                                <td class="fw-semibold text-white">{{ $order->product?->service?->name ?? '-' }} - {{ $order->product?->item ?? '-' }}</td>
                                <td class="text-muted">{{ $order->data }}</td>
                                <td>{!! badgeStatusBayar($order->status) !!}</td>
                                <td class="small text-muted">{{ $order->created_at }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
