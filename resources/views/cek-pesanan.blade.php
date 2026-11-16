@extends('layouts.app')

@section('content')
    <div class="container" id="game">
        <!-- Search Invoice Hero Card -->
        <div class="cyber-step-card mb-4">
            <div class="cyber-step-header">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa-solid fa-magnifying-glass-dollar"></i></span>
                    <div>
                        <h5 class="cyber-step-title">Lacak Status Pesanan</h5>
                        <small class="text-muted" style="font-size: 0.78rem;">Masukkan nomor Invoice untuk memeriksa status pembayaran & pengiriman</small>
                    </div>
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                <label for="invoiceInput" class="form-label fw-semibold small text-light mb-2">Nomor Invoice</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-receipt"></i></span>
                    <input type="text" onchange="SearchOrder()" id="invoiceInput" class="form-control"
                        placeholder="Contoh: 90642xxxxx" aria-label="Nomor Invoice" autocomplete="off">
                    <button type="button" onclick="SearchOrder()" class="btn btn-primary px-4">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Cek Pesanan
                    </button>
                </div>
            </div>
        </div>

        <!-- Track Result Card -->
        <div class="cyber-step-card mb-4" style="display: none" id="showTrack">
            <div class="cyber-step-header">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa-solid fa-bolt"></i></span>
                    <h5 class="cyber-step-title">Hasil Pencarian: <span class="text-pink-light font-cyber" id="invoiceNumber"></span></h5>
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle text-white">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Invoice</th>
                                <th>No. HP</th>
                                <th>Total Harga</th>
                                <th>Status Bayar / Pesanan</th>
                            </tr>
                        </thead>
                        <tbody id="result">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Real-Time Recent Transactions Card -->
        <div class="cyber-step-card">
            <div class="cyber-step-header">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa-solid fa-clock-rotate-left"></i></span>
                    <div>
                        <h5 class="cyber-step-title">Transaksi Real-Time Terakhir</h5>
                        <small class="text-muted" style="font-size: 0.76rem;">Daftar 50 pesanan terbaru yang masuk ke sistem</small>
                    </div>
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle text-white">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Invoice</th>
                                <th>No. HP</th>
                                <th>Total Harga</th>
                                <th>Status Bayar</th>
                                <th>Status Pesanan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders10 as $order)
                                @if ($order->product?->item == '' || $order->product?->item == null)
                                    @continue
                                @endif
                                <tr>
                                    <td class="small text-muted">{{ $order->created_at }}</td>
                                    <td class="fw-bold font-cyber text-pink-light">{{ sensor($order?->invoice) }}</td>
                                    <td>{{ sensor($order?->phone) }}</td>
                                    @php
                                        $total = rupiah($order->product?->price) ?? 'Tidak tersedia';
                                    @endphp
                                    <td class="fw-semibold">{{ $total }}</td>
                                    <td>{!! badgeStatusBayar($order?->status) !!}</td>
                                    <td>{!! badgeStatusOrder($order?->order_status) !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        function SearchOrder() {
            $('#showTrack').hide();
            var invoice = $('#invoiceInput').val();
            $.ajax({
                url: '/api/cek-pesanan',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    invoice: invoice
                },
                success: function(data) {
                    if (data.success) {
                        $('#showTrack').show(300);
                        $('#invoiceNumber').html(data.invoice);
                        $('#result').html(data.html);
                    } else {
                        $('#showTrack').show(100);
                        $('#invoiceNumber').html('Tidak ditemukan');
                        $('#result').html(data.html);
                    }
                }
            });
        }

        var urlParams = new URLSearchParams(window.location.search);
        var invoice = urlParams.get('invoice');
        if (invoice) {
            $('#invoiceInput').val(invoice);
            SearchOrder();
        }
    </script>
@endsection
