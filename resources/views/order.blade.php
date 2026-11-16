@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row g-4">
            <!-- Left Column: Game Info Card (Sticky on Desktop) -->
            <div class="col-lg-4">
                <div class="cyber-step-card p-3 p-md-4" style="position: sticky; top: 88px;">
                    <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom" style="border-color: rgba(255,255,255,0.08) !important;">
                        <img src="{{ $service->image }}" class="rounded-4 shadow"
                            style="width: 84px; height: 84px; object-fit: cover; border: 2px solid rgba(255, 42, 133, 0.45);"
                            alt="{{ $service->name }}">
                        <div>
                            <span class="badge rounded-pill mb-1" style="background: rgba(255, 42, 133, 0.16); color: #ff7ab8; font-size: 0.7rem;">
                                <i class="fa-solid fa-bolt me-1"></i>PROSES OTOMATIS
                            </span>
                            <h4 class="fw-bold text-white mb-1" style="font-size: 1.2rem;">{{ $service->name }}</h4>
                            <div class="d-flex align-items-center gap-2 small text-muted" style="font-size: 0.76rem;">
                                <span><i class="fa-solid fa-clock text-pink me-1"></i>24 Jam</span>
                                <span>&bull;</span>
                                <span><i class="fa-solid fa-shield-check text-pink me-1"></i>Resmi</span>
                            </div>
                        </div>
                    </div>

                    <div class="text-light small" style="line-height: 1.65; color: #c8c8dc !important;">
                        {!! $service->description !!}
                    </div>

                    <div class="mt-3 pt-3 border-top" style="border-color: rgba(255,255,255,0.08) !important;">
                        <h6 class="fw-bold text-white small mb-2"><i class="fa-solid fa-circle-info text-pink me-1"></i> Cara Top Up:</h6>
                        <ol class="ps-3 mb-0 text-muted" style="font-size: 0.8rem; line-height: 1.6;">
                            <li>Masukkan Data Akun / ID Tujuan dengan benar.</li>
                            <li>Pilih Nominal item yang diinginkan.</li>
                            <li>Pilih Metode Pembayaran yang tersedia.</li>
                            <li>Masukkan Nomor WhatsApp aktif lalu klik <b>Beli Sekarang</b>.</li>
                        </ol>
                    </div>
                </div>
            </div>

            <!-- Right Column: Interactive Step-by-Step Order Form -->
            <div class="col-lg-8">
                <!-- STEP 1: ISI DATA -->
                <div class="cyber-step-card">
                    <div class="cyber-step-header">
                        <div class="cyber-step-title-group">
                            <span class="cyber-step-number">01</span>
                            <div>
                                <h5 class="cyber-step-title">Masukkan Data Akun</h5>
                                <small class="text-muted" style="font-size: 0.76rem;">Pastikan ID / Server sudah sesuai sebelum melanjutkan</small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-bs-toggle="modal"
                            data-bs-target="#petunjuk">
                            <i class="fa-solid fa-circle-question text-pink me-1"></i> Petunjuk
                        </button>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        @php
                            $path = explode('/', url()->current());
                            $codegame = end($path);
                        @endphp
                        <input type="hidden" value="{{ $codegame }}" id="codegame">
                        <div class="row g-3">
                            @for ($i = 0; $i < $service->required_form; $i++)
                                @php
                                    $label = json_decode($service->form_fields, true)[$i];
                                    if (strpos($label, '|') !== false) {
                                        $isOption = true;
                                        $labelOpt = explode('|', $label)[0];
                                        $options = explode(',', explode('|', $label)[1]);
                                    } else {
                                        $isOption = false;
                                    }
                                @endphp

                                @if ($isOption)
                                    <div class="col-md-6">
                                        <label for="data_{{ $i }}" class="form-label fw-semibold small text-light mb-1">{{ $labelOpt }}</label>
                                        <select name="data[]" id="data_{{ $i }}" class="form-select">
                                            <option value="">Pilih {{ $labelOpt }}</option>
                                            @foreach ($options as $option)
                                                @php $val = explode(":", $option); @endphp
                                                <option value="{{ $val[0] }}">{{ $val[1] }}</option>
                                            @endforeach
                                        </select>
                                        <small class="text-danger fw-semibold d-block mt-1" id="error_{{ $i }}" style="display: none"></small>
                                    </div>
                                @else
                                    <div class="col-md-6">
                                        <label for="data_{{ $i }}" class="form-label fw-semibold small text-light mb-1">{{ $label }}</label>
                                        <input autocomplete="off" autocapitalize="off" type="text" name="data[]" id="data_{{ $i }}"
                                            class="form-control" placeholder="Masukkan {{ $label }}" required>
                                        <small class="text-danger fw-semibold d-block mt-1" id="error_{{ $i }}" style="display: none"></small>
                                    </div>
                                @endif
                            @endfor
                        </div>
                        <div class="card-footer mt-3 rounded-3" id="footerAlert" style="display: none"></div>
                    </div>
                </div>

                <!-- STEP 2: PILIH NOMINAL -->
                <div class="cyber-step-card">
                    <div class="cyber-step-header">
                        <div class="cyber-step-title-group">
                            <span class="cyber-step-number">02</span>
                            <div>
                                <h5 class="cyber-step-title">Pilih Nominal Layanan</h5>
                                <small class="text-muted" style="font-size: 0.76rem;">Klik salah satu item di bawah untuk melihat metode pembayaran</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-2 g-md-3">
                            @foreach (\App\Models\Products::where('service_id', $service->id)->get() as $product)
                                @php
                                    if (isReseller()) {
                                        $price = $product->price - ($product->price - $product->price * 0.05);
                                        $reseller = '<i class="fa fa-star text-warning me-1"></i>';
                                    } else {
                                        $price = $product->price;
                                        $reseller = '';
                                    }
                                @endphp
                                <div class="col-md-4 col-6">
                                    <input type="radio" class="btn-check" name="item" data-price="{{ $price }}"
                                        data-pid="{{ $product->id }}" data-item="{{ $product->provider_item }}"
                                        data-product="{{ $product->service->name }} - {{ $product->item }}"
                                        onchange="selectedProduct(this)" id="item_{{ $product->id }}" autocomplete="off">
                                    <label class="btn cyber-nominal-label w-100 h-100" for="item_{{ $product->id }}">
                                        <div class="nominal-name">
                                            <span>{{ $product->item }}</span>
                                            <i class="fa-solid fa-gem"></i>
                                        </div>
                                        <div class="nominal-price">
                                            {!! $reseller !!}{{ rupiah($price) }}
                                        </div>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- STEP 3: PILIH METODE PEMBAYARAN -->
                <div class="cyber-step-card">
                    <div class="cyber-step-header">
                        <div class="cyber-step-title-group">
                            <span class="cyber-step-number">03</span>
                            <div>
                                <h5 class="cyber-step-title">Pilih Metode Pembayaran</h5>
                                <small class="text-muted" style="font-size: 0.76rem;">* Harga sudah termasuk biaya admin merchant masing-masing metode</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-2 g-md-3" id="RowPayment">
                            <div class="col-12">
                                <div class="text-center py-4 rounded-3" style="background: rgba(255,255,255,0.02); border: 1px dashed rgba(255, 42, 133, 0.3);">
                                    <i class="fa-solid fa-hand-pointer text-pink fs-4 mb-2 d-block"></i>
                                    <span class="text-muted small">Silakan pilih <b>Nominal Layanan</b> terlebih dahulu untuk menampilkan harga & metode pembayaran.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 4: KONFIRMASI & BELI -->
                <div class="cyber-step-card">
                    <div class="cyber-step-header">
                        <div class="cyber-step-title-group">
                            <span class="cyber-step-number">04</span>
                            <div>
                                <h5 class="cyber-step-title">Konfirmasi & Nomor WhatsApp</h5>
                                <small class="text-muted" style="font-size: 0.76rem;">Bukti transaksi dan status pesanan akan dikirimkan ke nomor ini</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <label for="phone" class="form-label fw-semibold small text-light mb-1">
                            Nomor WhatsApp <span class="text-pink">*</span>
                        </label>
                        <div class="input-group mb-2">
                            <span class="input-group-text"><i class="fa-brands fa-whatsapp"></i></span>
                            <input type="number" id="phone" name="phone" class="form-control" placeholder="089123456789" required>
                        </div>
                        <small class="text-danger fw-semibold d-block mb-2" id="error_phone" style="display:none"></small>
                        <p class="text-muted mb-3" style="font-size: 0.78rem;">
                            <i class="fa-solid fa-shield-halved text-pink me-1"></i> Dengan menekan tombol beli, saya menyetujui Ketentuan Layanan yang berlaku.
                        </p>

                        @if (request()->is('order/mobile-legends') || request()->is('order/mobile-legends-paket-a') || request()->is('order/free-fire') || request()->is('order/valorant'))
                            <button type="button" class="btn btn-primary w-100 py-3 fs-6" id="chekUsername"
                                @if (preg_match('/free-fire/', request()->url())) data-code="free-fire"
                                @elseif(preg_match('/mobile-legends/', request()->url())) data-code="mobile-legends"
                                @elseif(preg_match('/valorant/', request()->url())) data-code="valorant" @endif
                                onclick="checkUsername()">
                                <i class="fa-solid fa-bolt me-2"></i> Beli Sekarang
                            </button>
                        @else
                            <button type="button" id="submitOrder" class="btn btn-primary w-100 py-3 fs-6">
                                <i class="fa-solid fa-bolt me-2"></i> Beli Sekarang
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Petunjuk -->
    <div class="modal fade" id="petunjuk" tabindex="-1" aria-labelledby="petunjukLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="petunjukLabel">
                        <i class="fa-solid fa-circle-question text-pink me-2"></i>Petunjuk Pengisian Data
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <img src="{{ asset('assets/frontend/img/petunjuk.jpg') }}" class="img-fluid rounded-3 w-100" alt="Petunjuk">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary btn-sm px-4" data-bs-dismiss="modal">Mengerti</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        $(document).ready(function() {
            if (localStorage.getItem('{{ $service->slug }}_data_1')) {
                $('#data_1').val(localStorage.getItem('{{ $service->slug }}_data_1'));
            }
            if (localStorage.getItem('{{ $service->slug }}_data_2')) {
                $('#data_2').val(localStorage.getItem('{{ $service->slug }}_data_2'));
            }
            if (localStorage.getItem('{{ $service->slug }}_data_0')) {
                $('#data_0').val(localStorage.getItem('{{ $service->slug }}_data_0'));
            }
            if (localStorage.getItem('phone')) {
                $('#phone').val(localStorage.getItem('phone'));
            }
        });

        function autokecil(dt) {
            return dt.value.toLowerCase();
        }

        function rupiah(angka) {
            var reverse = angka.toString().split('').reverse().join(''),
                ribuan = reverse.match(/\d{1,3}/g);
            ribuan = ribuan.join('.').split('').reverse().join('');
            return "Rp " + ribuan;
        }

        function loadPayment(price) {
            $.ajax({
                url: '/api/payment/channels',
                type: 'GET',
                success: function(data) {
                    $(".preloader").hide(100);
                    var d = data.data;
                    $('#RowPayment').html('');

                    d.forEach(function(d) {
                        var percentFee = d.total_fee.percent;
                        var flatFee = d.total_fee.flat;
                        var totalFee = (price * percentFee) / 100 + flatFee;
                        const paymentTotal = Math.round(price + totalFee);
                        if (price < 10000) {
                            if (d.group !== 'E-Wallet') {
                                return;
                            }
                        }
                        var templates =
                            '<div class="col-md-6">' +
                            '<input type="radio" class="btn-check" name="payment_method" id="btn-' + d.code + '" autocomplete="off" data-fee="' + flatFee + '" data-feepercent="' + percentFee + '">' +
                            '<label class="btn cyber-payment-label w-100 d-flex align-items-center justify-content-between gap-2" for="btn-' + d.code + '">' +
                            '<div class="d-flex align-items-center gap-2 text-start">' +
                            '<span class="pay-logo-box"><img src="' + d.icon_url + '" alt="' + d.name + '"></span>' +
                            '<div><div class="fw-bold text-white" style="font-size:0.82rem;">' + d.name + '</div><small class="text-muted" style="font-size:0.7rem;">Otomatis</small></div>' +
                            '</div>' +
                            '<span class="fw-bold text-pink-light" style="font-size:0.86rem;">' + rupiah(paymentTotal) + '</span>' +
                            '</label></div>';

                        $('#RowPayment').append(templates);
                    });
                }
            });
        }

        function selectedProduct(peller) {
            var price = $(peller).data('price');
            var pid = $(peller).data('pid');
            var item = $(peller).data('item');
            $(".preloader").show(100);
            $('#RowPayment').html('<div class="col-12 text-center py-3 text-muted small"><i class="fa fa-spinner fa-spin text-pink me-2"></i>Memuat metode pembayaran...</div>');
            loadPayment(price);
        }

        function checkUsername() {
            var data1 = $('#data_0').val();
            var data2 = $('#data_1').val();
            var code = $('#chekUsername').data('code');
            if (data1 == '' || data2 == '') {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: 'Data tidak boleh kosong!',
                    background: '#13131d',
                    color: '#fff',
                    confirmButtonColor: '#ff2a85'
                });
                return false;
            }
            $.ajax({
                url: '/api/games/validate?code=' + code + '&target=' + encodeURIComponent(data1) + '&target2=' + encodeURIComponent(data2),
                type: 'GET',
                beforeSend: function() {
                    $(".preloader").show(100);
                },
                success: function(data) {
                    $(".preloader").hide(100);
                    if (data.message == 'Success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Akun Ditemukan',
                            text: 'Username : ' + data.data,
                            background: '#13131d',
                            color: '#fff',
                            confirmButtonColor: '#ff2a85',
                            confirmButtonText: '<i class="fa fa-shopping-cart"></i> Lanjutkan pembayaran!',
                        }).then((result) => {
                            if (result.isConfirmed) {
                                continueOrder();
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Oops...',
                            text: 'Username tidak tersedia!',
                            background: '#13131d',
                            color: '#fff',
                            confirmButtonColor: '#ff2a85'
                        });
                    }
                }
            });
            return;
        }

        function continueOrder() {
            var pid = $('input[name=item]:checked').data('pid');
            var item = $('input[name=item]:checked').data('item');
            var checkedPayment = $('input[name=payment_method]:checked').attr('id');
            var payment = checkedPayment ? checkedPayment.replace('btn-', '') : undefined;
            var phone = $('#phone').val();
            var product = $('input[name=item]:checked').data('product');
            var price = $('input[name=item]:checked').data('price');
            var flatFee = $('input[name=payment_method]:checked').data('fee');
            var percentFee = $('input[name=payment_method]:checked').data('feepercent');
            var totalFee = (price * percentFee) / 100 + flatFee;
            var paymentTotal = price + totalFee;

            var errors = 0;
            var getdata = $('[name="data[]"]').map(function(index, elem) {
                if ($(this).val() == '') {
                    $(this).focus();
                    $('#error_' + index).show();
                    $('#error_' + index).html("Masukan data terlebih dahulu");
                    errors += 1;
                    return;
                } else {
                    $('#error_' + index).hide();
                    localStorage.setItem('{{ $service->slug }}_data_' + index, $(this).val());
                    return $(this).val();
                }
            }).get();

            phone = phone.replace(/-/g, '').replace(/ /g, '').replace(/\(/g, '').replace(/\)/g, '');
            if (phone.match(/^0/)) {
                phone = phone.replace(/^0/, '0');
            }
            localStorage.setItem('phone', phone);

            if (payment == undefined) {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: 'Silahkan pilih metode pembayaran terlebih dahulu!',
                    background: '#13131d',
                    color: '#fff',
                    confirmButtonColor: '#ff2a85'
                });
                errors += 1;
                return;
            }

            if (phone == '') {
                $('#phone').focus();
                $('#error_phone').show();
                $('#error_phone').html("Masukan nomor telepon terlebih dahulu");
                errors += 1;
                return;
            }

            var checkoutData = {
                'product': product,
                'pid': pid,
                'item': item,
                'payment_method': payment,
                'price': price,
                'amount': price,
                'fee': totalFee,
                'total': paymentTotal,
                'phone': phone,
                'data': getdata
            };

            if (errors == 0) {
                $.ajax({
                    url: '/api/payment/make',
                    type: 'POST',
                    data: checkoutData,
                    beforeSend: function() {
                        $('#submitOrder').html('<i class="fa fa-spinner fa-spin"></i> Memproses Pesanan...');
                    },
                    success: function(data) {
                        $('#submitOrder').html('<i class="fa-solid fa-bolt me-2"></i> Beli Sekarang');
                        if (data.success) {
                            window.location.href = '/payment/' + data.invoice;
                            return;
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Oops...',
                                text: data.message,
                                background: '#13131d',
                                color: '#fff',
                                confirmButtonColor: '#ff2a85'
                            });
                        }
                    },
                    error: function(data) {
                        $('#submitOrder').html('<i class="fa-solid fa-bolt me-2"></i> Beli Sekarang');
                        Swal.fire({
                            icon: 'error',
                            title: 'Oops...',
                            text: 'Terjadi kesalahan, silahkan coba lagi!',
                            background: '#13131d',
                            color: '#fff',
                            confirmButtonColor: '#ff2a85'
                        });
                    }
                });
            } else {
                return;
            }
        }

        $('#submitOrder').click(function() {
            return continueOrder();
        });
    </script>
@endsection
