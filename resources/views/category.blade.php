@extends('layouts.app')

@section('content')
    <div class="container my-3" style="max-width: 780px;">
        <div class="cyber-step-card">
            <div class="cyber-step-header">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa-solid fa-bolt"></i></span>
                    <div>
                        <h5 class="cyber-step-title">{{ strtoupper($params->slug) }}</h5>
                        <small class="text-muted" style="font-size: 0.78rem;">Masukkan nomor tujuan dan pilih produk layanan</small>
                    </div>
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                <form action="" method="post">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-light">Nomor Tujuan</label>
                        <input type="text" name="tujuan" class="form-control"
                            placeholder="Masukkan ID Game / No. HP / No. Tagihan / No. Meter PLN">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-light">Pilih Kategori Produk</label>
                        <select name="category" id="category" class="form-select">
                            @foreach ($data as $dt)
                                <option data-type="{{ $dt->item }}" data-prepost="{{ $dt->name }}"
                                    data-price="{{ $dt->price }}" value="{{ $dt->provider_item }}">
                                    ({{ $dt->name }}) {{ $dt->item }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small text-light">Harga</label>
                        <input type="text" class="form-control fw-bold text-pink-light" value="" id="hrg" disabled>
                    </div>
                    <div>
                        <input type="button" onclick="loadConfirm()" id="kfrm" value="Konfirmasi Pesanan"
                            class="btn btn-primary w-100 py-2">
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="confirm" tabindex="-1" aria-labelledby="confirm" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-white" id="checkoutProduct"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive mb-3">
                        <table class="table align-middle text-white">
                            <tr>
                                <td class="text-muted small">Produk</td>
                                <td class="fw-bold" id="detail_product"></td>
                            </tr>
                            <tr>
                                <td class="text-muted small">Tujuan</td>
                                <td class="fw-semibold" id="detail_tujuan"></td>
                            </tr>
                            <tr>
                                <td class="text-muted small">Harga</td>
                                <td class="fw-bold text-pink-light" id="detail_harga"></td>
                            </tr>
                        </table>
                    </div>
                    <h6 class="fw-bold text-white mb-3"><i class="fa-solid fa-wallet text-pink me-2"></i>Pilih Metode Pembayaran</h6>
                    <div class="row g-2" id="RowPayment"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-danger" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary px-4" id="bayar">Bayar Sekarang</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script type="text/javascript">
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
                beforeSend: function() {
                    $('#RowPayment').html('<div class="col-12 text-center py-3 text-muted">Memuat metode pembayaran...</div>');
                },
                success: function(data) {
                    var d = data.data;
                    $('#RowPayment').html('');
                    d.forEach(function(d) {
                        var percentFee = d.total_fee.percent;
                        var flatFee = d.total_fee.flat;
                        var totalFee = (price * percentFee) / 100 + flatFee;
                        var paymentTotal = Math.round(price + totalFee);
                        if (price < 10000) {
                            if (d.group !== 'E-Wallet') {
                                return;
                            }
                        }
                        var templates =
                            '<div class="col-md-6">' +
                            '<input type="radio" class="btn-check" name="payment_method" id="btn-' + d.code + '" autocomplete="off" data-fee="' + flatFee + '" data-feepercent="' + percentFee + '">' +
                            '<label class="btn cyber-payment-label w-100 d-flex justify-content-between align-items-center" for="btn-' + d.code + '">' +
                            '<span class="pay-logo-box"><img src="' + d.icon_url + '" alt="' + d.name + '"></span>' +
                            '<span class="fw-bold text-pink-light">' + rupiah(paymentTotal) + '</span>' +
                            '</label></div>';
                        $('#RowPayment').append(templates);
                    });
                },
                error: function(err) {
                    window.location.reload();
                }
            });
        }

        function loadConfirm() {
            var kfm = document.getElementById('kfrm');
            kfm.disabled = true;
            kfm.value = 'Loading...';

            var mdl = document.getElementById('confirm');
            var category = $('#category').val();
            var tujuan = $('input[name="tujuan"]').val();
            var prepost = $('#category option:selected').data('prepost');
            var type = $('#category option:selected').data('type');
            var name = $('#category option:selected').text();
            var price = $('#category option:selected').data('price');
            document.getElementById('checkoutProduct').innerHTML = name + ' - ' + tujuan;
            document.getElementById('detail_product').innerHTML = name;
            document.getElementById('detail_tujuan').innerHTML = prepost + tujuan;
            document.getElementById('detail_harga').innerHTML = rupiah(price);

            if (tujuan == '') {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: 'Nomor Tujuan Tidak Boleh Kosong',
                    background: '#13131d',
                    color: '#fff',
                    confirmButtonColor: '#ff2a85'
                });
                kfm.disabled = false;
                kfm.value = 'Konfirmasi Pesanan';
                return;
            }

            var myModal = new bootstrap.Modal(mdl, {
                keyboard: false,
                backdrop: 'static',
            });
            loadPayment(price);
            setTimeout(() => {
                myModal.show();
                kfm.disabled = false;
                kfm.value = 'Konfirmasi Pesanan';
            }, 800);
        }

        $('#bayar').click(function() {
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
            $.ajax({
                url: '/api/payment/make',
                type: 'POST',
                data: checkoutData,
                beforeSend: function() {
                    $('#submitOrder').html('<i class="fa fa-spinner fa-spin"></i> Loading');
                },
                success: function(data) {
                    $('#submitOrder').html('<i class="fa fa-shopping-cart"></i> Beli Sekarang');
                    if (data.success) {
                        window.location.href = '/payment/' + data.invoice;
                        return;
                    } else {
                        window.location.reload();
                    }
                },
                error: function(data) {
                    window.location.reload();
                }
            });
        });

        $('#category').change(function() {
            var prx = $(this).find(':selected').data('price');
            if (prx) {
                $('#hrg').val(rupiah(prx));
            }
        }).trigger('change');
    </script>
@endsection
