@extends('layouts.app')

@section('content')
    @php
        $dd = json_decode($order->data, true);
        if ($order->product?->service?->slug == 'mobile-legends-paket-a') {
            $valgame = 'mobile-legends';
        } else {
            $valgame = $order->product?->service?->slug;
        }
        $paymentGateway = $paymentGateway ?? \App\Models\PaymentGateway::where('code', $order->payment_method)->first();
        $isManualOrder = str_starts_with((string) $order->reference, 'MANUAL-') || ($paymentGateway && $paymentGateway->isManual());
        $isBalanceOrder = str_starts_with((string) $order->reference, 'KEKOWALLET')
            || str_starts_with((string) $order->reference, 'TDYWALLET')
            || ($paymentGateway && $paymentGateway->isBalance());
        $itemSubtotal = max(0, (int) $order->total - (int) $order->fee);
        $discountAmount = max(0, (int) ($order->discount_amount ?? 0));
        $originalSubtotal = $itemSubtotal + $discountAmount;
    @endphp
    <input type="hidden" id="codegame" value="{{ $valgame }}">
    <input type="hidden" id="data_0" value="{{ @$dd[0] }}">
    <input type="hidden" id="data_1" value="{{ @$dd[1] }}">

    <!-- Invoice Content -->
    <div class="container my-3">
        <div class="cyber-step-card" id="invoice">
            <!-- Invoice Top Header -->
            <div class="cyber-step-header flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="cyber-step-number"><i class="fa-solid fa-receipt"></i></span>
                    <div>
                        <small class="text-muted d-block" style="font-size: 0.74rem;">NOMOR INVOICE (KLIK UNTUK SALIN)</small>
                        <h5 class="fw-bold text-white mb-0 font-cyber d-flex align-items-center gap-2" style="cursor:pointer"
                            onclick="coffy('{{ $order->invoice }}')">
                            <span>#{{ $order->invoice }}</span>
                            <i class="fa-regular fa-copy text-pink fs-6"></i>
                        </h5>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3"
                        onclick="coffy('{{ url('/payment/' . $order->invoice) }}')">
                        <i class="fa-solid fa-share-nodes text-pink me-1"></i> Bagikan
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3"
                        onclick="window.location.reload()">
                        <i class="fa-solid fa-rotate text-pink me-1"></i> Refresh
                    </button>
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="printinvoice()">
                        <i class="fa-solid fa-print me-1"></i> Cetak
                    </button>
                </div>
            </div>

            <div class="card-body p-3 p-md-4 text-white">
                <div class="row g-4">
                    <!-- Left Column: Detail Transaksi & Rincian Harga -->
                    <div class="col-lg-6">
                        <div class="p-3 rounded-4 h-100" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.07);">
                            <h6 class="fw-bold text-white mb-3 d-flex align-items-center gap-2">
                                <i class="fa-solid fa-circle-info text-pink"></i> Detail Transaksi
                            </h6>

                            <div class="table-responsive">
                                <table class="table table-borderless align-middle mb-0 text-white">
                                    <tbody>
                                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.06);">
                                            <td class="text-muted small py-2">Layanan / Produk</td>
                                            <td class="fw-bold text-end py-2">
                                                {{ $order->product?->service?->name }} - <span class="text-pink-light">{{ $order->product?->item }}</span>
                                            </td>
                                        </tr>
                                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.06);">
                                            <td class="text-muted small py-2">Data Tujuan</td>
                                            <td class="fw-semibold text-end py-2">
                                                {{ @implode(' | ', json_decode($order->data)) }} <span id="detailData" class="text-pink-light">--</span>
                                            </td>
                                        </tr>
                                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.06);">
                                            <td class="text-muted small py-2">Metode Pembayaran</td>
                                            <td class="fw-semibold text-end py-2" id="payment_method">{{ $paymentGateway?->name ?? $order->payment_method }}</td>
                                        </tr>
                                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.06);">
                                            <td class="text-muted small py-2">Status Pembayaran</td>
                                            <td class="text-end py-2">{!! badgeStatusBayar($order->status) !!}</td>
                                        </tr>
                                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.06);">
                                            <td class="text-muted small py-2">Status Pesanan</td>
                                            <td class="text-end py-2">{!! badgeStatusOrder($order->order_status) !!}</td>
                                        </tr>
                                        @if (!empty($order->promo_code))
                                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.06);">
                                                <td class="text-muted small py-2">Kode Voucher</td>
                                                <td class="text-end py-2 fw-bold" style="color: #75b798;">{{ $order->promo_code }}</td>
                                            </tr>
                                        @endif
                                        @if (!empty($order->referral_code))
                                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.06);">
                                                <td class="text-muted small py-2">Kode Referral</td>
                                                <td class="text-end py-2 fw-bold text-pink-light">{{ $order->referral_code }}</td>
                                            </tr>
                                        @endif
                                        <tr>
                                            <td class="text-muted small py-2">Keterangan / SN</td>
                                            <td class="text-end py-2 small">{{ $order->note ?: '-' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-3 pt-3 border-top" style="border-color: rgba(255, 42, 133, 0.25) !important;">
                                <h6 class="fw-bold text-white mb-2 small text-uppercase" style="letter-spacing: 0.6px;">
                                    <i class="fa-solid fa-wallet text-pink me-1"></i> Rincian Pembayaran
                                </h6>
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <span>Harga Produk</span>
                                    <span class="text-white">{{ rupiah($originalSubtotal) }}</span>
                                </div>
                                @if ($discountAmount > 0)
                                    <div class="d-flex justify-content-between small mb-1" style="color: #75b798;">
                                        <span>Diskon Voucher ({{ $order->promo_code }})</span>
                                        <span class="fw-semibold">- {{ rupiah($discountAmount) }}</span>
                                    </div>
                                @endif
                                <div class="d-flex justify-content-between small text-muted mb-2">
                                    <span>Biaya Merchant</span>
                                    <span class="text-white">{{ rupiah($order->fee) }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center p-3 rounded-3 mt-2"
                                    style="background: rgba(255, 42, 133, 0.12); border: 1px solid rgba(255, 42, 133, 0.35);">
                                    <span class="fw-bold text-white">Total Pembayaran</span>
                                    <span class="fw-bold fs-5 text-pink-light font-cyber" style="cursor: pointer;"
                                        onclick="coffy('{{ $order->total }}')" title="Klik untuk salin nominal">
                                        {{ rupiah($order->total) }} <i class="fa-regular fa-copy ms-1 fs-6"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Kode Pembayaran / QRIS & Petunjuk -->
                    <div class="col-lg-6">
                        <div class="p-3 rounded-4 h-100" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.07);">
                            <h6 class="fw-bold text-white mb-3 d-flex align-items-center gap-2">
                                <i class="fa-solid fa-qrcode text-pink"></i> Instruksi & Kode Pembayaran
                            </h6>

                            @if ($isBalanceOrder)
                                <div class="p-4 rounded-3 mb-3 text-center"
                                    style="background: rgba(25, 135, 84, 0.14); border: 1px solid rgba(25, 135, 84, 0.35);">
                                    <i class="fa-solid fa-circle-check text-success fs-1 mb-2 d-block"></i>
                                    <h6 class="fw-bold text-white mb-1">Pembayaran via {{ $paymentGateway?->name ?? 'Saldo Akun' }}</h6>
                                    <p class="small text-muted mb-0">Saldo akun Anda telah terpotong sebesar <strong class="text-white">{{ rupiah($order->total) }}</strong>. Pesanan sedang diproses.</p>
                                </div>
                            @elseif ($isManualOrder)
                                <div class="p-3 rounded-3 mb-3 text-center"
                                    style="background: #0d0d15; border: 1px solid rgba(255, 42, 133, 0.25);">
                                    <span class="badge rounded-pill mb-2" style="background: rgba(255,42,133,0.18); color: #ff7ab8;">MANUAL TRANSFER</span>
                                    <small class="text-muted d-block mb-1">Metode: <strong class="text-white" id="metode_bayar">{{ $paymentGateway?->name ?? $order->payment_method }}</strong></small>
                                    @if ($paymentGateway?->account_number)
                                        <small class="text-muted d-block mb-1">Nomor Rekening / E-Wallet (klik untuk salin):</small>
                                        <div id="pay_code" class="fw-bold fs-4 text-pink-light py-1" style="word-break: break-all; cursor: pointer;"
                                            onclick="coffy('{{ $paymentGateway->account_number }}')">
                                            {{ $paymentGateway->account_number }} <i class="fa-regular fa-copy fs-6 ms-1"></i>
                                        </div>
                                    @endif
                                    @if ($paymentGateway?->account_name)
                                        <small class="text-light d-block mb-2">Atas Nama: <strong>{{ $paymentGateway->account_name }}</strong></small>
                                    @endif
                                    @if ($paymentGateway?->resolvedQrImageUrl())
                                        <div class="bg-white d-inline-block p-2 rounded-3 my-2">
                                            <img src="{{ $paymentGateway->resolvedQrImageUrl() }}" style="max-width: 240px;" class="img-fluid" alt="QRIS Manual">
                                        </div>
                                    @endif
                                    <div class="small text-warning mt-2">
                                        <i class="fa-solid fa-clock me-1"></i>Transfer tepat <strong>{{ rupiah($order->total) }}</strong>, lalu tunggu verifikasi admin.
                                    </div>
                                </div>

                                <h6 class="fw-bold text-white small mb-2">
                                    <i class="fa-solid fa-list-check text-pink me-1"></i> Petunjuk Pembayaran Manual
                                </h6>
                                @php
                                    $manualSteps = $paymentGateway ? $paymentGateway->instructionSteps() : [];
                                    if (empty($manualSteps)) {
                                        $manualSteps = [
                                            'Transfer tepat sebesar ' . rupiah($order->total) . ' ke rekening / QRIS di atas.',
                                            'Pastikan nama penerima sudah sesuai sebelum mengkonfirmasi transfer.',
                                            'Simpan bukti transfer dan tunggu konfirmasi dari admin.',
                                        ];
                                    }
                                @endphp
                                <div class="p-3 rounded-3 small" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06);">
                                    <ol class="ps-3 mb-0" style="color: #d8d8e8; line-height: 1.7;">
                                        @foreach ($manualSteps as $step)
                                            <li>{{ $step }}</li>
                                        @endforeach
                                    </ol>
                                </div>
                            @else
                                <div class="p-3 rounded-3 mb-3 text-center"
                                    style="background: #0d0d15; border: 1px solid rgba(255, 42, 133, 0.25);">
                                    <small class="text-muted d-block mb-1">Metode: <strong class="text-white" id="metode_bayar">{{ $paymentGateway?->name ?? $order->payment_method }}</strong></small>
                                    <small class="text-muted d-block mb-2">Nomor Tujuan / Kode Bayar / QRIS:</small>
                                    <div id="pay_code" class="fw-bold fs-5 text-pink-light py-1" style="word-break: break-all;">-</div>
                                </div>

                                <h6 class="fw-bold text-white small mb-2">
                                    <i class="fa-solid fa-list-check text-pink me-1"></i> Petunjuk Pembayaran
                                </h6>
                                <div class="accordion accordion-flush" id="accordionFlushExample">
                                    <div id="petunjuk">
                                        <div class="text-muted small py-2">Memuat petunjuk pembayaran...</div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End Invoice Content -->
@endsection

@section('js')
    <script type="text/javascript">
        $(document).ready(function() {
            function checkOrder() {
                @if (empty($_GET['success']) && !empty($order->trxid))
                    $.ajax({
                        url: '/api/games/check?trxid={{ urlencode($order->trxid) }}&invoice={{ urlencode($order->invoice) }}',
                        type: 'GET',
                        dataType: 'json',
                        success: function(data) {
                            if (data.result) {
                                if (data.data.status == 'success') {
                                    window.location.href = '/payment/{{ $order->invoice }}?success=1';
                                }
                            }
                        },
                    });
                @endif
                return;
            }

            function checkPayment() {
                $.ajax({
                    url: '/api/payment/check/{{ $order->reference }}',
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        if (data.success || data.order_status == 'success') {
                            window.location.reload();
                        }
                    },
                    error: function(err) {
                        console.log(err);
                    }
                });
            }

            function loadPayment() {
                $.ajax({
                    url: '/api/payment/detail/{{ $order->reference }}',
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        $('#payment_method').html(data.data.payment_name);

                        var instructions = data.data.instructions || [];
                        var petunjukBayar = '';
                        instructions.forEach(function(item, index) {
                            petunjukBayar += '<div class="accordion-item"><h2 class="accordion-header" id="flushHeading' + index + '"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flushCollapse' + index + '" aria-expanded="false" aria-controls="flushCollapse' + index + '">' + item.title + '</button></h2><div id="flushCollapse' + index + '" class="accordion-collapse collapse" aria-labelledby="flushHeading' + index + '" data-bs-parent="#accordionFlushExample"><div class="accordion-body small">';
                            item.steps.forEach(function(step, sIndex) {
                                petunjukBayar += '<p class="mb-2" style="color:#d8d8e8 !important;">' + (sIndex + 1) + '. ' + step + '</p>';
                            });
                            petunjukBayar += '</div></div></div>';
                        });
                        $('#petunjuk').html(petunjukBayar);

                        if (data.data.pay_code == null) {
                            if (data.data.qr_url == null || data.data.qr_url == undefined) {
                                @if (!isset($_GET['return']))
                                    window.location.href = data.data.pay_url;
                                @endif
                            } else {
                                $('#pay_code').html('<div class="bg-white d-inline-block p-2 rounded-3 my-1"><img src="' + data.data.qr_url + '" style="max-width:240px;" class="img-fluid"></div>');
                            }
                        } else {
                            $('#pay_code').html('<span style="cursor:pointer;" onclick="coffy(\'' + data.data.pay_code + '\')">' + data.data.pay_code + ' <i class="fa-regular fa-copy fs-6 ms-1"></i></span>');
                        }
                        $('#metode_bayar').html(data.data.payment_name);
                    },
                    error: function(err) {
                        console.log(err);
                    }
                });
            }

            function checkNickname() {
                var target1 = $('#data_0').val();
                var target2 = ($('#data_1').val() == undefined) ? '' : $('#data_1').val();
                var codegame = $('#codegame').val();
                $.ajax({
                    url: '/api/games/validate',
                    type: 'GET',
                    data: {
                        code: codegame,
                        target: target1,
                        additional_target: target2
                    },
                    success: function(data) {
                        if (data.result) {
                            $('#detailData').html(' (<b>' + data.data + '</b>)');
                        } else {
                            $('#detailData').html(' (<b class="text-danger">--</b>)');
                        }
                    }
                });
            }

            @if ($order->status == 'pending')
                setInterval(checkPayment, 5000);
            @endif
            checkNickname();
            checkOrder();
            setInterval(checkOrder, 10000);
            @if ($order->status == 'pending' && !$isManualOrder && !$isBalanceOrder)
                loadPayment();
            @endif
        });

        function printinvoice() {
            var divToPrint = document.getElementById('invoice');
            var newWin = window.open('', 'Print-Window');
            newWin.document.open();
            newWin.document.write('<html><body onload="window.print()">' + divToPrint.innerHTML + '</body></html>');
            newWin.document.close();
            setTimeout(function() {
                newWin.close();
            }, 10);
        }

        function coffy(text) {
            navigator.clipboard.writeText(text).then(function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil Disalin',
                    text: 'Tersalin ke clipboard: ' + text,
                    background: '#13131d',
                    color: '#fff',
                    confirmButtonColor: '#ff2a85'
                });
            }, function(err) {
                console.error('Async: Could not copy text: ', err);
            });
        }
    </script>
@endsection
