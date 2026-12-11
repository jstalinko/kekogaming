@extends('_lyt.app')

@section('content')
    @if (session('error'))
        <div class="alert alert-danger rounded-3 border-0 mb-3" style="background: rgba(220, 53, 69, 0.2); color: #ea868f;">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger rounded-3 border-0 mb-3" style="background: rgba(220, 53, 69, 0.2); color: #ea868f;">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ $errors->first() }}
        </div>
    @endif

    @php
        $mode = $isEdit ? $gateway->mode : \App\Models\PaymentGateway::MODE_MANUAL;
        $isManual = $mode === \App\Models\PaymentGateway::MODE_MANUAL;
        $isBalance = $mode === \App\Models\PaymentGateway::MODE_BALANCE;
    @endphp

    <div class="cyber-step-card">
        <div class="cyber-step-header flex-wrap gap-2">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-credit-card"></i></span>
                <div>
                    <h5 class="cyber-step-title mb-0">
                        {{ $isEdit ? 'Edit Payment Gateway: ' . $gateway->name : 'Tambah Payment Manual Transfer' }}
                    </h5>
                    <small class="text-muted" style="font-size: 0.78rem;">
                        @if ($isManual)
                            Konfigurasi rekening bank, e-wallet, atau QRIS untuk transfer manual
                        @elseif ($isBalance)
                            Metode pembayaran menggunakan saldo akun (hanya tampil ketika user login)
                        @else
                            Metode pembayaran otomatis dari API TriPay
                        @endif
                    </small>
                </div>
            </div>
            <a href="{{ route('adminpanel.payments') }}" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <div class="card-body p-3 p-md-4">
            <form action="{{ $isEdit ? route('adminpanel.payments.update', $gateway->id) : route('adminpanel.payments.store') }}"
                  method="POST" enctype="multipart/form-data">
                @csrf

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="code" class="form-label small fw-semibold text-light">Kode Payment <span class="text-pink">*</span></label>
                        <input type="text" name="code" id="code" class="form-control text-uppercase"
                            value="{{ old('code', $gateway->code ?? '') }}"
                            placeholder="cth: MANUAL_BCA"
                            {{ $isEdit && !$isManual ? 'readonly' : 'required' }}>
                        <small class="text-muted">Unik, huruf besar/angka/garis bawah (tanpa spasi).</small>
                    </div>
                    <div class="col-md-4">
                        <label for="name" class="form-label small fw-semibold text-light">Nama Tampilan <span class="text-pink">*</span></label>
                        <input type="text" name="name" id="name" class="form-control"
                            value="{{ old('name', $gateway->name ?? '') }}"
                            placeholder="cth: Transfer Bank BCA" required>
                    </div>
                    <div class="col-md-4">
                        <label for="group_name" class="form-label small fw-semibold text-light">Grup / Kategori</label>
                        <input type="text" name="group_name" id="group_name" class="form-control"
                            value="{{ old('group_name', $gateway->group_name ?? ($isManual ? 'Transfer Bank' : '')) }}"
                            placeholder="cth: Transfer Bank / E-Wallet / QRIS">
                    </div>
                </div>

                @if ($isManual)
                    <div class="p-3 rounded-3 mb-3" style="background: rgba(255, 42, 133, 0.06); border: 1px solid rgba(255, 42, 133, 0.25);">
                        <h6 class="fw-bold text-white small mb-3"><i class="fa-solid fa-building-columns text-pink me-1"></i> Tujuan Transfer Manual</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="account_number" class="form-label small fw-semibold text-light">Nomor Rekening / E-Wallet</label>
                                <input type="text" name="account_number" id="account_number" class="form-control"
                                    value="{{ old('account_number', $gateway->account_number ?? '') }}"
                                    placeholder="cth: 1234567890 atau 08123456789">
                            </div>
                            <div class="col-md-6">
                                <label for="account_name" class="form-label small fw-semibold text-light">Atas Nama (A/N)</label>
                                <input type="text" name="account_name" id="account_name" class="form-control"
                                    value="{{ old('account_name', $gateway->account_name ?? '') }}"
                                    placeholder="cth: PT BeliItem Indonesia">
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="qr_image" class="form-label small fw-semibold text-light">Gambar QRIS Manual (Opsional)</label>
                                <input type="file" name="qr_image" id="qr_image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                                <small class="text-muted">Upload gambar QRIS jika metode ini menggunakan QRIS manual (maks 2MB).</small>
                            </div>
                            @if ($isEdit && $gateway->resolvedQrImageUrl())
                                <div class="col-md-6 d-flex align-items-center gap-3">
                                    <img src="{{ $gateway->resolvedQrImageUrl() }}" alt="QRIS" class="rounded-2 bg-white p-1" style="max-height: 90px;">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="remove_qr_image" value="1" id="remove_qr_image">
                                        <label class="form-check-label small text-danger" for="remove_qr_image">Hapus gambar QRIS</label>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="row g-3 mb-3">
                    @if (!$isBalance)
                        <div class="col-md-3">
                            <label for="fee_flat" class="form-label small fw-semibold text-light">Biaya Tetap (IDR)</label>
                            <input type="number" name="fee_flat" id="fee_flat" class="form-control" min="0"
                                value="{{ old('fee_flat', $gateway->fee_flat ?? 0) }}">
                        </div>
                        <div class="col-md-3">
                            <label for="fee_percent" class="form-label small fw-semibold text-light">Biaya Persen (%)</label>
                            <input type="number" name="fee_percent" id="fee_percent" class="form-control" min="0" max="100" step="0.01"
                                value="{{ old('fee_percent', $gateway->fee_percent ?? 0) }}">
                        </div>
                    @endif
                    <div class="col-md-3">
                        <label for="min_amount" class="form-label small fw-semibold text-light">Minimal Transaksi (IDR)</label>
                        <input type="number" name="min_amount" id="min_amount" class="form-control" min="0"
                            value="{{ old('min_amount', $gateway->min_amount ?? 0) }}">
                    </div>
                    <div class="col-md-3">
                        <label for="max_amount" class="form-label small fw-semibold text-light">Maksimal Transaksi (IDR)</label>
                        <input type="number" name="max_amount" id="max_amount" class="form-control" min="0"
                            value="{{ old('max_amount', $gateway->max_amount ?? '') }}" placeholder="Kosong = tanpa batas">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label for="icon_url" class="form-label small fw-semibold text-light">URL Icon (Opsional)</label>
                        <input type="text" name="icon_url" id="icon_url" class="form-control"
                            value="{{ old('icon_url', $gateway->icon_url ?? '') }}"
                            placeholder="https://... atau images/...">
                    </div>
                    <div class="col-md-4">
                        <label for="icon_file" class="form-label small fw-semibold text-light">Atau Upload Logo (Opsional)</label>
                        <input type="file" name="icon_file" id="icon_file" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                    <div class="col-md-3">
                        <label for="sort_order" class="form-label small fw-semibold text-light">Urutan Tampil</label>
                        <input type="number" name="sort_order" id="sort_order" class="form-control"
                            value="{{ old('sort_order', $gateway->sort_order ?? 10) }}">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="instructions" class="form-label small fw-semibold text-light">Instruksi Pembayaran (1 langkah per baris)</label>
                    <textarea name="instructions" id="instructions" rows="4" class="form-control"
                        placeholder="Buka aplikasi m-banking / e-wallet Anda&#10;Transfer tepat sesuai total nominal tagihan&#10;Simpan bukti transfer dan tunggu konfirmasi admin">{{ old('instructions', $gateway->instructions ?? '') }}</textarea>
                </div>

                <div class="form-check form-switch mb-4">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="is_active" value="1"
                        {{ old('is_active', $gateway->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label text-light fw-semibold" for="is_active">Aktifkan metode pembayaran ini di halaman order</label>
                </div>

                <button type="submit" class="btn btn-primary px-4 py-2">
                    <i class="fa-solid fa-floppy-disk me-1"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Payment Manual' }}
                </button>
            </form>
        </div>
    </div>
@endsection
