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
        @if (session('success'))
            <div class="alert alert-success rounded-3 border-0 mb-3 mx-auto" style="max-width: 820px; background: rgba(25, 135, 84, 0.2); color: #75b798;">
                <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger rounded-3 border-0 mb-3 mx-auto" style="max-width: 820px; background: rgba(220, 53, 69, 0.2); color: #ea868f;">
                <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger rounded-3 border-0 mb-3 mx-auto" style="max-width: 820px; background: rgba(220, 53, 69, 0.2); color: #ea868f;">
                <i class="fa-solid fa-circle-exclamation me-2"></i>{{ $errors->first() }}
            </div>
        @endif

        <div class="cyber-step-card mx-auto" style="max-width: 820px;">
            <div class="cyber-step-header">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa fa-wallet"></i></span>
                    <div>
                        <h5 class="cyber-step-title">Deposit Saldo Akun</h5>
                        <small class="text-muted" style="font-size: 0.78rem;">Pilih nominal deposit dan selesaikan pembayaran via QRIS</small>
                    </div>
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                <form method="post" action="/saldo/deposit">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label fw-semibold small text-light mb-2">Pilih Nominal Deposit</label>
                        <div class="row g-2">
                            <div class="col-md-3 col-6">
                                <input type="radio" name="nominal" id="dp_100000" class="btn-check" value="100000">
                                <label class="btn cyber-nominal-label w-100" for="dp_100000">
                                    <span class="nominal-name"><span>Deposit</span><i class="fa fa-coins"></i></span>
                                    <span class="nominal-price">Rp 100.000</span>
                                </label>
                            </div>
                            <div class="col-md-3 col-6">
                                <input type="radio" name="nominal" id="dp_200000" class="btn-check" value="200000">
                                <label class="btn cyber-nominal-label w-100" for="dp_200000">
                                    <span class="nominal-name"><span>Deposit</span><i class="fa fa-coins"></i></span>
                                    <span class="nominal-price">Rp 200.000</span>
                                </label>
                            </div>
                            <div class="col-md-3 col-6">
                                <input type="radio" name="nominal" id="dp_300000" class="btn-check" value="300000">
                                <label class="btn cyber-nominal-label w-100" for="dp_300000">
                                    <span class="nominal-name"><span>Deposit</span><i class="fa fa-coins"></i></span>
                                    <span class="nominal-price">Rp 300.000</span>
                                </label>
                            </div>
                            <div class="col-md-3 col-6">
                                <input type="radio" name="nominal" id="dp_400000" class="btn-check" value="400000">
                                <label class="btn cyber-nominal-label w-100" for="dp_400000">
                                    <span class="nominal-name"><span>Deposit</span><i class="fa fa-coins"></i></span>
                                    <span class="nominal-price">Rp 400.000</span>
                                </label>
                            </div>
                            <div class="col-md-4 col-6">
                                <input type="radio" name="nominal" id="dp_500000" class="btn-check" value="500000">
                                <label class="btn cyber-nominal-label w-100" for="dp_500000">
                                    <span class="nominal-name"><span>Deposit</span><i class="fa fa-coins"></i></span>
                                    <span class="nominal-price">Rp 500.000</span>
                                </label>
                            </div>
                            <div class="col-md-4 col-6">
                                <input type="radio" name="nominal" id="dp_1000000" class="btn-check" value="1000000">
                                <label class="btn cyber-nominal-label w-100" for="dp_1000000">
                                    <span class="nominal-name"><span>Deposit</span><i class="fa fa-coins"></i></span>
                                    <span class="nominal-price">Rp 1.000.000</span>
                                </label>
                            </div>
                            <div class="col-md-4 col-12">
                                <input type="radio" name="nominal" id="dp_2000000" class="btn-check" value="2000000">
                                <label class="btn cyber-nominal-label w-100" for="dp_2000000">
                                    <span class="nominal-name"><span>Deposit VIP</span><i class="fa fa-crown"></i></span>
                                    <span class="nominal-price">Rp 2.000.000</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-light">Angka Unik</label>
                            <input type="text" name="angka_unik" class="form-control"
                                value="{{ substr(date('dH') + auth()->user()->id, 0, 3) }}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-light">Total Deposit (Harus Ditransfer)</label>
                            <input type="text" name="total" class="form-control fw-bold text-pink-light" value="0" readonly>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold small text-light">Nama Pengirim (A/N)</label>
                        <input type="text" name="nama_pengirim" class="form-control" placeholder="Masukkan nama sesuai rekening / e-wallet pengirim" required>
                    </div>

                    <div>
                        <button type="button" data-bs-toggle="modal" data-bs-target="#qris" class="btn btn-primary w-100 py-2">
                            <i class="fa fa-qrcode me-1"></i> Lanjutkan Pembayaran QRIS
                        </button>
                    </div>

                    <!-- QRIS Modal -->
                    <div class="modal fade" tabindex="-1" aria-labelledby="qris" id="qris" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <div>
                                        <h5 class="modal-title fw-bold text-white mb-0">Deposit QRIS Payment</h5>
                                        <small class="text-muted">Scan kode QR di bawah ini sesuai nominal total</small>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body text-center">
                                    <img src="{{ asset('images/QRIS-TURATURU.jpeg') }}" class="img-fluid rounded-3 p-2 bg-white" style="max-height: 360px;" alt="qris">
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-danger" data-bs-dismiss="modal">Tutup</button>
                                    <button type="submit" class="btn btn-primary px-4">Konfirmasi Deposit</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if (isset($deposits) && $deposits->count() > 0)
            <div class="cyber-step-card mx-auto mt-4" style="max-width: 820px;">
                <div class="cyber-step-header">
                    <div class="cyber-step-title-group">
                        <span class="cyber-step-number"><i class="fa fa-clock-rotate-left"></i></span>
                        <div>
                            <h5 class="cyber-step-title">Riwayat Request Deposit Terakhir</h5>
                            <small class="text-muted" style="font-size: 0.78rem;">Status konfirmasi manual QRIS oleh admin</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-3 p-md-4 table-responsive">
                    <table class="table table-hover align-middle text-white mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Pengirim (A/N)</th>
                                <th>Nominal</th>
                                <th>Total Transfer</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deposits as $dep)
                                <tr>
                                    <td class="small text-muted">{{ $dep->created_at }}</td>
                                    <td class="text-white">{{ $dep->sender_name ?: '-' }}</td>
                                    <td class="fw-bold text-white">{{ rupiah($dep->amount) }}</td>
                                    <td class="fw-bold text-pink-light">{{ rupiah($dep->total_transfer ?? $dep->amount) }}</td>
                                    <td>
                                        @if ($dep->status === \App\Models\Mutasi::STATUS_SUCCESS)
                                            <span class="badge bg-success">APPROVED</span>
                                        @elseif ($dep->status === \App\Models\Mutasi::STATUS_FAILED)
                                            <span class="badge bg-danger">REJECTED</span>
                                        @else
                                            <span class="badge bg-warning text-dark">PENDING</span>
                                        @endif
                                        @if ($dep->admin_note)
                                            <small class="d-block text-muted mt-1">{{ $dep->admin_note }}</small>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection

@section('js')
    <script>
        $(document).ready(function() {
            $('input[name="nominal"]').on('change', function() {
                var nominal = $(this).val();
                var angka_unik = $('input[name="angka_unik"]').val();
                var total = parseInt(nominal) + parseInt(angka_unik);
                $('input[name="total"]').val(total);
            });
        });
    </script>
@endsection
