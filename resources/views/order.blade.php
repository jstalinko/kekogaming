@extends('layouts.app')

@section('content')
    <style>
        @keyframes balancePulseGlow {
            0%, 100% {
                border-color: rgba(255, 193, 7, 0.85);
                box-shadow: 0 0 12px rgba(255, 193, 7, 0.35), 0 0 22px rgba(255, 42, 133, 0.2);
            }
            50% {
                border-color: rgba(255, 42, 133, 0.95);
                box-shadow: 0 0 20px rgba(255, 193, 7, 0.65), 0 0 32px rgba(255, 42, 133, 0.45);
            }
        }

        @keyframes balanceStarBlink {
            0%, 100% {
                opacity: 1;
                transform: scale(1) rotate(0deg);
                filter: drop-shadow(0 0 6px rgba(255, 193, 7, 0.9));
            }
            50% {
                opacity: 0.4;
                transform: scale(1.22) rotate(12deg);
                filter: drop-shadow(0 0 10px rgba(255, 224, 102, 1));
            }
        }

        @keyframes balanceShimmer {
            0% {
                transform: translateX(-120%) skewX(-20deg);
            }
            100% {
                transform: translateX(260%) skewX(-20deg);
            }
        }

        .cyber-payment-balance {
            background: linear-gradient(135deg, rgba(255, 193, 7, 0.16) 0%, rgba(255, 42, 133, 0.18) 55%, rgba(22, 22, 36, 0.98) 100%) !important;
            border: 1.5px solid rgba(255, 193, 7, 0.85) !important;
            animation: balancePulseGlow 2s ease-in-out infinite;
            position: relative;
            overflow: hidden;
        }

        .cyber-payment-balance::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 38%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 224, 102, 0.16), transparent);
            animation: balanceShimmer 3.2s ease-in-out infinite;
            pointer-events: none;
        }

        .cyber-payment-balance:hover {
            background: linear-gradient(135deg, rgba(255, 193, 7, 0.24) 0%, rgba(255, 42, 133, 0.26) 55%, rgba(26, 26, 44, 0.98) 100%) !important;
            border-color: #ffd54f !important;
        }

        .btn-check:checked + .cyber-payment-balance {
            background: linear-gradient(135deg, rgba(255, 193, 7, 0.3) 0%, rgba(255, 42, 133, 0.32) 60%, rgba(24, 24, 38, 0.98) 100%) !important;
            border-color: #ffd54f !important;
            box-shadow: 0 0 24px rgba(255, 193, 7, 0.6), inset 0 0 0 1px #ffd54f !important;
        }

        .cyber-payment-balance .pay-logo-box-balance {
            background: linear-gradient(135deg, #ffc107 0%, #ff2a85 100%) !important;
            color: #ffffff !important;
            box-shadow: 0 0 12px rgba(255, 193, 7, 0.45);
        }

        .balance-star-blink {
            color: #ffd54f;
            animation: balanceStarBlink 1.3s ease-in-out infinite;
        }

        .balance-highlight-badge {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
            color: #141420;
            font-size: 0.64rem;
            font-weight: 800;
            letter-spacing: 0.4px;
            padding: 2px 7px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            box-shadow: 0 0 10px rgba(255, 193, 7, 0.45);
        }
    </style>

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

                <!-- STEP 2: PILIH ITEM -->
                <div class="cyber-step-card">
                    <div class="cyber-step-header flex-wrap gap-2">
                        <div class="cyber-step-title-group">
                            <span class="cyber-step-number">02</span>
                            <div>
                                <h5 class="cyber-step-title">Pilih Item</h5>
                                <small class="text-muted" style="font-size: 0.76rem;">Klik salah satu item di bawah untuk melihat metode pembayaran</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        @php
                            $itemList = $products ?? \App\Models\Products::with('service')
                                ->withCount('orders')
                                ->where('service_id', $service->id)
                                ->orderBy('price', 'asc')
                                ->get();
                            $initialLimit = 12;
                        @endphp

                        <!-- Search Bar & Price/Popularity Filters -->
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 mb-3">
                            <div class="input-group input-group-sm" style="max-width: 320px;">
                                <span class="input-group-text"><i class="fa-solid fa-magnifying-glass text-pink"></i></span>
                                <input type="text" id="itemSearchInput" class="form-control"
                                    placeholder="Cari item (cth: Diamond, Weekly)..." autocomplete="off">
                                <button type="button" id="clearItemSearch" class="btn btn-outline-secondary d-none"
                                    onclick="clearItemSearch()" title="Hapus pencarian">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>

                            <div class="cyber-category-pills flex-wrap" id="itemFilterButtons">
                                <button type="button" class="cyber-pill-btn item-sort-btn active py-1 px-3" data-sort="default"
                                    onclick="setItemSort(this, 'default')">
                                    <i class="fa-solid fa-border-all"></i> Semua
                                </button>
                                <button type="button" class="cyber-pill-btn item-sort-btn py-1 px-3" data-sort="termurah"
                                    onclick="setItemSort(this, 'termurah')">
                                    <i class="fa-solid fa-arrow-down-short-wide"></i> Termurah
                                </button>
                                <button type="button" class="cyber-pill-btn item-sort-btn py-1 px-3" data-sort="termahal"
                                    onclick="setItemSort(this, 'termahal')">
                                    <i class="fa-solid fa-arrow-up-wide-short"></i> Termahal
                                </button>
                                <button type="button" class="cyber-pill-btn item-sort-btn py-1 px-3" data-sort="terlaris"
                                    onclick="setItemSort(this, 'terlaris')">
                                    <i class="fa-solid fa-fire"></i> Terlaris
                                </button>
                            </div>
                        </div>

                        <div class="row g-2 g-md-3" id="itemGrid">
                            @foreach ($itemList as $product)
                                @php
                                    if (isReseller()) {
                                        $price = $product->effectiveResellerPrice();
                                        $reseller = '<i class="fa fa-star text-warning me-1"></i>';
                                    } else {
                                        $price = $product->price;
                                        $reseller = '';
                                    }
                                    $soldCount = (int) ($product->orders_count ?? 0);
                                @endphp
                                <div class="col-md-4 col-6 order-item-card {{ $loop->index >= $initialLimit ? 'd-none' : '' }}"
                                    data-default-order="{{ $loop->index }}"
                                    data-price="{{ $price }}"
                                    data-sold="{{ $soldCount }}"
                                    data-name="{{ strtolower($product->item . ' ' . $product->name) }}">
                                    <input type="radio" class="btn-check" name="item" data-price="{{ $price }}"
                                        data-pid="{{ $product->id }}" data-item="{{ $product->provider_item }}"
                                        data-product="{{ $product->service->name }} - {{ $product->item }}"
                                        onchange="selectedProduct(this)" id="item_{{ $product->id }}" autocomplete="off">
                                    <label class="btn cyber-nominal-label w-100 h-100" for="item_{{ $product->id }}">
                                        <div class="nominal-name">
                                            <span>{{ $product->item }}</span>
                                            <i class="fa-solid fa-gem"></i>
                                        </div>
                                        <div class="nominal-price d-flex align-items-center justify-content-between gap-1 flex-wrap">
                                            <span>{!! $reseller !!}{{ rupiah($price) }}</span>
                                            @if ($soldCount > 0)
                                                <small class="text-muted fw-normal" style="font-size: 0.68rem;">
                                                    {{ $soldCount }} terjual
                                                </small>
                                            @endif
                                        </div>
                                    </label>
                                </div>
                            @endforeach
                        </div>

                        <div id="itemEmptyState" class="text-center py-4 d-none">
                            <i class="fa-solid fa-box-open text-pink fs-3 mb-2 d-block"></i>
                            <p class="text-muted small mb-0">Item yang Anda cari tidak ditemukan.</p>
                        </div>

                        <div id="loadMoreWrap" class="text-center mt-3 {{ count($itemList) <= $initialLimit ? 'd-none' : '' }}">
                            <button type="button" id="loadMoreItemsBtn" class="btn btn-outline-danger rounded-pill px-4 py-2 btn-sm fw-semibold"
                                onclick="loadMoreItems()">
                                <i class="fa-solid fa-angles-down text-pink me-1"></i>
                                Muat Lebih Banyak
                                <span id="loadMoreRemaining" class="badge rounded-pill ms-1"
                                    style="background: rgba(255,42,133,0.2); color: #ff7ab8;">
                                    +{{ max(0, count($itemList) - $initialLimit) }}
                                </span>
                            </button>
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
                        <!-- Kode Voucher / Promo -->
                        <div class="mb-3 p-3 rounded-3" style="background: rgba(255, 42, 133, 0.05); border: 1px solid rgba(255, 42, 133, 0.22);">
                            <label for="promo_code" class="form-label fw-semibold small text-light mb-1">
                                <i class="fa-solid fa-ticket text-pink me-1"></i> Kode Voucher / Promo <span class="text-muted">(Opsional)</span>
                            </label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fa-solid fa-tag text-pink"></i></span>
                                <input type="text" id="promo_code" name="promo_code"
                                    class="form-control text-uppercase"
                                    placeholder="Masukkan kode voucher / promo jika ada"
                                    autocomplete="off">
                                <button type="button" class="btn btn-primary px-3" id="applyPromoBtn" onclick="applyPromoCode(false)">
                                    Pakai
                                </button>
                                <button type="button" class="btn btn-outline-secondary d-none" id="removePromoBtn" onclick="removePromoCode()" title="Hapus voucher">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                            <small class="d-block mt-1 d-none" id="promo_feedback"></small>
                        </div>

                        <div class="row g-2 g-md-3" id="RowPayment">
                            <div class="col-12">
                                <div class="text-center py-4 rounded-3" style="background: rgba(255,255,255,0.02); border: 1px dashed rgba(255, 42, 133, 0.3);">
                                    <i class="fa-solid fa-hand-pointer text-pink fs-4 mb-2 d-block"></i>
                                    <span class="text-muted small">Silakan pilih <b>Item</b> terlebih dahulu untuk menampilkan harga & metode pembayaran.</span>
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

                        <div class="mb-3 mt-3">
                            <label for="referral_code" class="form-label fw-semibold small text-light mb-1">
                                Kode Referral <span class="text-muted">(Opsional)</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-user-tag text-pink"></i></span>
                                <input type="text" id="referral_code" name="referral_code"
                                    class="form-control text-uppercase"
                                    value="{{ $referralCode ?? '' }}"
                                    placeholder="Masukkan kode referral jika ada"
                                    autocomplete="off">
                                <button type="button" class="btn btn-outline-danger" id="checkReferralBtn" onclick="checkReferralCode(false)">
                                    Cek
                                </button>
                            </div>
                            <small class="d-block mt-1 {{ !empty($referralCode) ? 'text-success' : 'd-none' }}" id="referral_feedback">
                                @if (!empty($referralCode))
                                    <i class="fa-solid fa-circle-check me-1"></i>Kode referral <b>{{ $referralCode }}</b> aktif{{ !empty($referrerName) ? ' (' . $referrerName . ')' : '' }}.
                                @endif
                            </small>
                        </div>

                        <!-- Ringkasan Pembayaran -->
                        <div id="orderSummaryBox" class="p-3 rounded-3 mb-3 d-none"
                            style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 42, 133, 0.28);">
                            <h6 class="fw-bold text-white small mb-2 text-uppercase" style="letter-spacing: 0.5px;">
                                <i class="fa-solid fa-receipt text-pink me-1"></i> Ringkasan Pembayaran
                            </h6>
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Harga Item</span>
                                <span class="text-white" id="summaryOriginalPrice">Rp 0</span>
                            </div>
                            <div class="d-flex justify-content-between small mb-1 d-none" id="summaryDiscountRow" style="color: #75b798;">
                                <span>Diskon Voucher (<strong id="summaryPromoCode"></strong>)</span>
                                <span class="fw-semibold" id="summaryDiscountAmount">- Rp 0</span>
                            </div>
                            <div class="d-flex justify-content-between small text-muted mb-2">
                                <span>Biaya Admin</span>
                                <span class="text-white" id="summaryFeeAmount">-</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: rgba(255,255,255,0.08) !important;">
                                <span class="fw-bold text-white small">Total Pembayaran</span>
                                <span class="fw-bold fs-6 text-pink-light font-cyber" id="summaryTotalAmount">Rp 0</span>
                            </div>
                        </div>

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

            if (!$('#referral_code').val()) {
                var cookieRef = getCookie('referral_code');
                if (cookieRef) {
                    $('#referral_code').val(cookieRef);
                    checkReferralCode(true);
                }
            }

            $('#referral_code').on('input', function() {
                $(this).val($(this).val().toUpperCase().replace(/[^A-Z0-9_-]/g, ''));
            });

            $('#promo_code').on('input', function() {
                var cleaned = $(this).val().toUpperCase().replace(/[^A-Z0-9_-]/g, '');
                $(this).val(cleaned);
                if (appliedPromo && cleaned !== appliedPromo.code) {
                    var selected = getSelectedItemState();
                    appliedPromo = null;
                    $('#removePromoBtn').addClass('d-none');
                    $('#promo_feedback').addClass('d-none').removeClass('text-success text-danger').html('');
                    if (selected) {
                        loadPayment(selected.price);
                        updateOrderSummary();
                    }
                }
            });

            $('#promo_code').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    applyPromoCode(false);
                }
            });

            $(document).on('change', 'input[name=payment_method]', function() {
                updateOrderSummary();
            });

            $('#itemSearchInput').on('input', function() {
                filterItemsBySearch($(this).val());
            });
            renderItems();
        });

        var itemPageSize = 12;
        var itemVisibleLimit = itemPageSize;
        var itemCurrentSort = 'default';
        var itemCurrentSearch = '';

        function setItemSort(btn, sortType) {
            $('.item-sort-btn').removeClass('active');
            $(btn).addClass('active');
            itemCurrentSort = sortType;
            itemVisibleLimit = itemPageSize;
            renderItems();
        }

        function filterItemsBySearch(query) {
            itemCurrentSearch = (query || '').trim().toLowerCase();
            $('#clearItemSearch').toggleClass('d-none', itemCurrentSearch.length === 0);
            itemVisibleLimit = itemPageSize;
            renderItems();
        }

        function clearItemSearch() {
            $('#itemSearchInput').val('');
            filterItemsBySearch('');
        }

        function loadMoreItems() {
            itemVisibleLimit += itemPageSize;
            renderItems();
        }

        function renderItems() {
            var grid = document.getElementById('itemGrid');
            if (!grid) return;

            var cards = Array.prototype.slice.call(grid.querySelectorAll('.order-item-card'));
            cards.sort(function(a, b) {
                var aPrice = parseFloat(a.getAttribute('data-price')) || 0;
                var bPrice = parseFloat(b.getAttribute('data-price')) || 0;
                var aSold = parseInt(a.getAttribute('data-sold'), 10) || 0;
                var bSold = parseInt(b.getAttribute('data-sold'), 10) || 0;
                var aDef = parseInt(a.getAttribute('data-default-order'), 10) || 0;
                var bDef = parseInt(b.getAttribute('data-default-order'), 10) || 0;

                if (itemCurrentSort === 'termurah') {
                    return aPrice - bPrice || aDef - bDef;
                }
                if (itemCurrentSort === 'termahal') {
                    return bPrice - aPrice || aDef - bDef;
                }
                if (itemCurrentSort === 'terlaris') {
                    return bSold - aSold || aPrice - bPrice;
                }
                return aDef - bDef;
            });

            var frag = document.createDocumentFragment();
            cards.forEach(function(card) {
                frag.appendChild(card);
            });
            grid.appendChild(frag);

            var matchedCount = 0;
            var shownCount = 0;
            cards.forEach(function(card) {
                var name = card.getAttribute('data-name') || '';
                var matches = !itemCurrentSearch || name.indexOf(itemCurrentSearch) !== -1;
                if (matches) {
                    matchedCount++;
                    if (matchedCount <= itemVisibleLimit) {
                        card.classList.remove('d-none');
                        shownCount++;
                    } else {
                        card.classList.add('d-none');
                    }
                } else {
                    card.classList.add('d-none');
                }
            });

            $('#itemEmptyState').toggleClass('d-none', matchedCount > 0);

            var remaining = matchedCount - shownCount;
            if (remaining > 0) {
                $('#loadMoreRemaining').text('+' + remaining);
                $('#loadMoreWrap').removeClass('d-none');
            } else {
                $('#loadMoreWrap').addClass('d-none');
            }
        }

        function getCookie(name) {
            var match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
            return match ? decodeURIComponent(match[1]) : '';
        }

        function checkReferralCode(silent) {
            var code = ($('#referral_code').val() || '').trim().toUpperCase();
            var feedback = $('#referral_feedback');

            if (!code) {
                feedback.addClass('d-none').removeClass('text-success text-danger').html('');
                return;
            }

            $.ajax({
                url: '/api/referral/check?code=' + encodeURIComponent(code),
                type: 'GET',
                success: function(res) {
                    if (res.success) {
                        $('#referral_code').val(res.code);
                        feedback
                            .removeClass('d-none text-danger')
                            .addClass('text-success')
                            .html('<i class="fa-solid fa-circle-check me-1"></i>Kode referral <b>' + res.code + '</b> valid (' + res.referrer_name + ').');
                    } else if (!silent) {
                        feedback
                            .removeClass('d-none text-success')
                            .addClass('text-danger')
                            .html('<i class="fa-solid fa-circle-exclamation me-1"></i>' + (res.message || 'Kode referral tidak valid.'));
                    }
                }
            });
        }

        function autokecil(dt) {
            return dt.value.toLowerCase();
        }

        function escapeHtml(str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function rupiah(angka) {
            var num = Math.max(0, Math.round(Number(angka) || 0));
            var reverse = num.toString().split('').reverse().join(''),
                ribuan = reverse.match(/\d{1,3}/g);
            ribuan = ribuan ? ribuan.join('.').split('').reverse().join('') : '0';
            return "Rp " + ribuan;
        }

        var appliedPromo = null;
        var userHasPin = false;

        function getSelectedItemState() {
            var el = $('input[name=item]:checked');
            if (!el.length) {
                return null;
            }
            return {
                pid: el.data('pid'),
                price: Number(el.data('price') || 0),
                item: el.data('item'),
                product: el.data('product')
            };
        }

        function getEffectivePricing() {
            var selected = getSelectedItemState();
            if (!selected) {
                return null;
            }
            var originalPrice = selected.price;
            var discount = 0;
            var promoCode = '';
            if (appliedPromo && String(appliedPromo.pid) === String(selected.pid)) {
                discount = Number(appliedPromo.discount || 0);
                promoCode = appliedPromo.code || '';
            }
            var payableAmount = Math.max(0, originalPrice - discount);
            return {
                pid: selected.pid,
                originalPrice: originalPrice,
                discount: discount,
                promoCode: promoCode,
                payableAmount: payableAmount
            };
        }

        function updateOrderSummary() {
            var pricing = getEffectivePricing();
            if (!pricing) {
                $('#orderSummaryBox').addClass('d-none');
                return;
            }

            $('#orderSummaryBox').removeClass('d-none');
            $('#summaryOriginalPrice').text(rupiah(pricing.originalPrice));

            if (pricing.discount > 0 && pricing.promoCode) {
                $('#summaryPromoCode').text(pricing.promoCode);
                $('#summaryDiscountAmount').text('- ' + rupiah(pricing.discount));
                $('#summaryDiscountRow').removeClass('d-none');
            } else {
                $('#summaryDiscountRow').addClass('d-none');
            }

            var checkedPaymentEl = $('input[name=payment_method]:checked');
            if (checkedPaymentEl.length) {
                var flatFee = Number(checkedPaymentEl.data('fee') || 0);
                var percentFee = Number(checkedPaymentEl.data('feepercent') || 0);
                var totalFee = Math.round(((pricing.payableAmount * percentFee) / 100) + flatFee);
                var paymentTotal = Math.round(pricing.payableAmount + totalFee);
                $('#summaryFeeAmount').text(rupiah(totalFee));
                $('#summaryTotalAmount').text(rupiah(paymentTotal));
            } else {
                $('#summaryFeeAmount').text('-');
                $('#summaryTotalAmount').text(rupiah(pricing.payableAmount));
            }
        }

        function applyPromoCode(silent) {
            var code = ($('#promo_code').val() || '').trim().toUpperCase();
            var feedback = $('#promo_feedback');
            var selected = getSelectedItemState();

            if (!code) {
                if (appliedPromo) {
                    removePromoCode();
                } else if (!silent) {
                    feedback
                        .removeClass('d-none text-success')
                        .addClass('text-danger')
                        .html('<i class="fa-solid fa-circle-exclamation me-1"></i>Masukkan kode voucher terlebih dahulu.');
                }
                return;
            }

            if (!selected) {
                if (!silent) {
                    feedback
                        .removeClass('d-none text-success')
                        .addClass('text-danger')
                        .html('<i class="fa-solid fa-circle-exclamation me-1"></i>Pilih item terlebih dahulu sebelum menggunakan kode voucher.');
                }
                return;
            }

            var $btn = $('#applyPromoBtn');
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

            $.ajax({
                url: '/api/cek-promo?code=' + encodeURIComponent(code) + '&pid=' + encodeURIComponent(selected.pid),
                type: 'GET',
                cache: false,
                success: function(res) {
                    $btn.prop('disabled', false).html('Pakai');
                    if (res && res.success) {
                        appliedPromo = {
                            pid: selected.pid,
                            promo_id: res.promo_id,
                            code: res.code,
                            type: res.type,
                            value: Number(res.value || 0),
                            original_price: Number(res.original_price || selected.price),
                            discount: Number(res.discount || 0),
                            final_price: Number(res.final_price || selected.price),
                            description: res.description || ''
                        };
                        $('#promo_code').val(res.code);
                        $('#removePromoBtn').removeClass('d-none');

                        var discDetail = res.type === 'percent' ? (' (' + res.value + '%)') : '';
                        var descHtml = res.description ? (' &mdash; ' + escapeHtml(res.description)) : '';
                        feedback
                            .removeClass('d-none text-danger')
                            .addClass('text-success')
                            .html('<i class="fa-solid fa-circle-check me-1"></i>Voucher <b>' + escapeHtml(res.code) + '</b> aktif! Hemat <b>' + rupiah(res.discount) + '</b>' + discDetail + descHtml);

                        loadPayment(appliedPromo.final_price);
                        updateOrderSummary();
                    } else {
                        var wasApplied = appliedPromo !== null;
                        appliedPromo = null;
                        $('#removePromoBtn').addClass('d-none');
                        feedback
                            .removeClass('d-none text-success')
                            .addClass('text-danger')
                            .html('<i class="fa-solid fa-circle-exclamation me-1"></i>' + escapeHtml((res && res.message) ? res.message : 'Kode voucher tidak valid.'));

                        if (wasApplied || !silent) {
                            loadPayment(selected.price);
                            updateOrderSummary();
                        }
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).html('Pakai');
                    appliedPromo = null;
                    $('#removePromoBtn').addClass('d-none');
                    feedback
                        .removeClass('d-none text-success')
                        .addClass('text-danger')
                        .html('<i class="fa-solid fa-circle-exclamation me-1"></i>Gagal memeriksa kode voucher. Silakan coba lagi.');
                    loadPayment(selected.price);
                    updateOrderSummary();
                }
            });
        }

        function removePromoCode() {
            appliedPromo = null;
            $('#promo_code').val('');
            $('#removePromoBtn').addClass('d-none');
            $('#promo_feedback').addClass('d-none').removeClass('text-success text-danger').html('');
            var selected = getSelectedItemState();
            if (selected) {
                loadPayment(selected.price);
                updateOrderSummary();
            }
        }

        function loadPayment(price) {
            price = Number(price) || 0;
            var prevSelectedCode = $('input[name=payment_method]:checked').val() || '';
            $.ajax({
                url: '/api/payment/channels?amount=' + encodeURIComponent(price),
                type: 'GET',
                cache: false,
                success: function(data) {
                    $(".preloader").hide(100);
                    var channels = (data && Array.isArray(data.data)) ? data.data : [];
                    var userBalance = Number(data && data.user_balance ? data.user_balance : 0);
                    userHasPin = Boolean(data && data.has_pin);
                    $('#RowPayment').html('');

                    if (channels.length === 0) {
                        $('#RowPayment').html(
                            '<div class="col-12"><div class="text-center py-4 rounded-3" style="background: rgba(255,255,255,0.02); border: 1px dashed rgba(255, 42, 133, 0.3);">' +
                            '<i class="fa-solid fa-circle-exclamation text-pink fs-4 mb-2 d-block"></i>' +
                            '<span class="text-muted small">Belum ada metode pembayaran aktif yang tersedia untuk nominal ini.</span>' +
                            '</div></div>'
                        );
                        updateOrderSummary();
                        return;
                    }

                    channels.forEach(function(ch) {
                        var percentFee = Number(ch.total_fee && ch.total_fee.percent ? ch.total_fee.percent : 0);
                        var flatFee = Number(ch.total_fee && ch.total_fee.flat ? ch.total_fee.flat : 0);
                        var totalFee = Math.round(((price * percentFee) / 100) + flatFee);
                        var paymentTotal = Math.round(price + totalFee);

                        var mode = ch.mode || 'automatic';
                        var isBalance = mode === 'balance';
                        var isManual = mode === 'manual';
                        var insufficientBalance = isBalance && userBalance < paymentTotal;

                        var badgeLabel = isBalance
                            ? 'Saldo Anda: <strong class="text-warning">' + rupiah(userBalance) + '</strong>'
                            : (isManual ? 'Manual Transfer • ' + escapeHtml(ch.group || 'Manual') : 'Otomatis • ' + escapeHtml(ch.group || 'TriPay'));

                        var logoHtml = ch.icon_url
                            ? '<img src="' + escapeHtml(ch.icon_url) + '" alt="' + escapeHtml(ch.name) + '">'
                            : '<i class="fa-solid ' + (isBalance ? 'fa-wallet text-white' : (isManual ? 'fa-building-columns text-pink' : 'fa-bolt text-pink')) + '"></i>';

                        var titleHtml = isBalance
                            ? '<div class="d-flex align-items-center flex-wrap gap-1"><i class="fa-solid fa-star balance-star-blink"></i><span class="fw-bold text-white" style="font-size:0.88rem;">' + escapeHtml(ch.name) + '</span><span class="balance-highlight-badge"><i class="fa-solid fa-star"></i> INSTAN &amp; BEBAS ADMIN</span></div>'
                            : '<div class="fw-bold text-white" style="font-size:0.82rem;">' + escapeHtml(ch.name) + '</div>';

                        var extraNote = '';
                        if (insufficientBalance) {
                            extraNote = '<small class="text-danger d-block mt-1" style="font-size:0.7rem;">Saldo tidak cukup — <a href="/saldo/deposit" class="text-warning fw-semibold text-decoration-underline">Top up saldo sekarang</a></small>';
                        } else if (isBalance && !userHasPin) {
                            extraNote = '<small class="text-warning d-block mt-1" style="font-size:0.7rem;"><i class="fa-solid fa-lock me-1"></i>PIN transaksi belum diatur — <a href="/dashboard?setup_pin=1" class="text-white fw-semibold text-decoration-underline">Atur PIN di Dashboard</a></small>';
                        }

                        var colClass = isBalance ? 'col-12' : 'col-md-6';
                        var labelExtraClass = (isBalance ? ' cyber-payment-balance' : '') + (insufficientBalance ? ' opacity-75' : '');
                        var logoBoxClass = 'pay-logo-box d-inline-flex align-items-center justify-content-center' + (isBalance ? ' pay-logo-box-balance' : '');
                        var priceClass = isBalance ? 'fw-bold text-warning text-nowrap' : 'fw-bold text-pink-light text-nowrap';

                        var codeAttr = escapeHtml(ch.code);
                        var isPrevSelected = prevSelectedCode !== '' && prevSelectedCode === ch.code && !insufficientBalance;
                        var templates =
                            '<div class="' + colClass + '">' +
                            '<input type="radio" class="btn-check" name="payment_method" id="btn-' + codeAttr + '" value="' + codeAttr + '" autocomplete="off" data-fee="' + flatFee + '" data-feepercent="' + percentFee + '" data-mode="' + escapeHtml(mode) + '"' + (insufficientBalance ? ' disabled' : '') + (isPrevSelected ? ' checked' : '') + '>' +
                            '<label class="btn cyber-payment-label w-100 d-flex align-items-center justify-content-between gap-2' + labelExtraClass + '" for="btn-' + codeAttr + '">' +
                            '<div class="d-flex align-items-center gap-2 text-start">' +
                            '<span class="' + logoBoxClass + '">' + logoHtml + '</span>' +
                            '<div>' + titleHtml +
                            '<small class="text-muted d-block" style="font-size:0.72rem;">' + badgeLabel + '</small>' +
                            extraNote +
                            '</div>' +
                            '</div>' +
                            '<span class="' + priceClass + '" style="font-size:' + (isBalance ? '0.94rem' : '0.86rem') + ';">' + rupiah(paymentTotal) + '</span>' +
                            '</label></div>';

                        $('#RowPayment').append(templates);
                    });

                    updateOrderSummary();
                },
                error: function() {
                    $(".preloader").hide(100);
                    $('#RowPayment').html(
                        '<div class="col-12 text-center py-3 text-danger small">Gagal memuat metode pembayaran. Silakan coba lagi.</div>'
                    );
                    updateOrderSummary();
                }
            });
        }

        function selectedProduct(peller) {
            var price = Number($(peller).data('price') || 0);
            $(".preloader").show(100);
            $('#RowPayment').html('<div class="col-12 text-center py-3 text-muted small"><i class="fa fa-spinner fa-spin text-pink me-2"></i>Memuat metode pembayaran...</div>');

            var enteredPromo = ($('#promo_code').val() || '').trim().toUpperCase();
            if (enteredPromo !== '' && appliedPromo !== null) {
                applyPromoCode(false);
            } else {
                loadPayment(price);
                updateOrderSummary();
            }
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

        function continueOrder(verifiedPin) {
            var pid = $('input[name=item]:checked').data('pid');
            var item = $('input[name=item]:checked').data('item');
            var checkedPaymentEl = $('input[name=payment_method]:checked');
            var payment = checkedPaymentEl.length ? (checkedPaymentEl.val() || checkedPaymentEl.attr('id').replace('btn-', '')) : undefined;
            var paymentMode = checkedPaymentEl.length ? String(checkedPaymentEl.data('mode') || '') : '';
            var phone = $('#phone').val();
            var product = $('input[name=item]:checked').data('product');
            var originalPrice = Number($('input[name=item]:checked').data('price') || 0);

            var rawPromoInput = ($('#promo_code').val() || '').trim().toUpperCase();
            if (rawPromoInput !== '' && (!appliedPromo || appliedPromo.code !== rawPromoInput || String(appliedPromo.pid) !== String(pid))) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Validasi Kode Voucher',
                    text: 'Silakan klik tombol "Pakai" untuk memvalidasi kode voucher terlebih dahulu, atau kosongkan kolom voucher.',
                    background: '#13131d',
                    color: '#fff',
                    confirmButtonColor: '#ff2a85'
                });
                return;
            }

            var discountAmount = (appliedPromo && String(appliedPromo.pid) === String(pid)) ? Number(appliedPromo.discount || 0) : 0;
            var payableAmount = Math.max(0, originalPrice - discountAmount);
            var flatFee = Number(checkedPaymentEl.data('fee') || 0);
            var percentFee = Number(checkedPaymentEl.data('feepercent') || 0);
            var totalFee = Math.round(((payableAmount * percentFee) / 100) + flatFee);
            var paymentTotal = Math.round(payableAmount + totalFee);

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

            var isBalancePayment = paymentMode === 'balance' || String(payment || '').toLowerCase() === 'kekowallet';
            if (errors == 0 && isBalancePayment) {
                if (!userHasPin) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'PIN Transaksi Wajib Diatur',
                        text: 'Untuk keamanan pembayaran dengan Saldo Akun, Anda wajib mengatur PIN 6 digit di Dashboard terlebih dahulu.',
                        showCancelButton: true,
                        confirmButtonText: '<i class="fa-solid fa-shield-halved me-1"></i> Atur PIN Sekarang',
                        cancelButtonText: 'Batal',
                        background: '#13131d',
                        color: '#fff',
                        confirmButtonColor: '#ff2a85',
                        cancelButtonColor: '#3a3a4d'
                    }).then(function(result) {
                        if (result.isConfirmed) {
                            window.location.href = '/dashboard?setup_pin=1';
                        }
                    });
                    return;
                }

                if (!verifiedPin) {
                    Swal.fire({
                        title: 'Masukkan PIN Transaksi',
                        html: '<p class="small text-muted mb-2">Konfirmasi pembayaran <strong class="text-white">' + rupiah(paymentTotal) + '</strong> menggunakan <strong class="text-warning">Saldo Akun</strong>.</p>',
                        input: 'password',
                        inputPlaceholder: '6 digit PIN',
                        inputAttributes: {
                            maxlength: 6,
                            minlength: 6,
                            inputmode: 'numeric',
                            pattern: '[0-9]*',
                            autocomplete: 'one-time-code',
                            style: 'text-align:center; letter-spacing:0.45em; font-size:1.3rem; font-weight:700;'
                        },
                        showCancelButton: true,
                        confirmButtonText: '<i class="fa-solid fa-lock me-1"></i> Konfirmasi &amp; Bayar',
                        cancelButtonText: 'Batal',
                        background: '#13131d',
                        color: '#fff',
                        confirmButtonColor: '#ff2a85',
                        cancelButtonColor: '#3a3a4d',
                        preConfirm: function(value) {
                            var pinVal = (value || '').trim();
                            if (!/^\d{6}$/.test(pinVal)) {
                                Swal.showValidationMessage('PIN harus terdiri dari 6 digit angka.');
                                return false;
                            }
                            return pinVal;
                        }
                    }).then(function(result) {
                        if (result.isConfirmed && result.value) {
                            continueOrder(result.value);
                        }
                    });
                    return;
                }
            }

            var checkoutData = {
                '_token': '{{ csrf_token() }}',
                'product': product,
                'pid': pid,
                'item': item,
                'payment_method': payment,
                'price': originalPrice,
                'discount': discountAmount,
                'amount': payableAmount,
                'fee': totalFee,
                'total': paymentTotal,
                'phone': phone,
                'data': getdata,
                'pin': verifiedPin || '',
                'promo_code': (appliedPromo && String(appliedPromo.pid) === String(pid)) ? appliedPromo.code : '',
                'referral_code': ($('#referral_code').val() || '').trim().toUpperCase()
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
                        } else if (data.pin_not_set && data.redirect) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'PIN Transaksi Wajib Diatur',
                                text: data.message,
                                showCancelButton: true,
                                confirmButtonText: 'Atur PIN Sekarang',
                                cancelButtonText: 'Batal',
                                background: '#13131d',
                                color: '#fff',
                                confirmButtonColor: '#ff2a85',
                                cancelButtonColor: '#3a3a4d'
                            }).then(function(result) {
                                if (result.isConfirmed) {
                                    window.location.href = data.redirect;
                                }
                            });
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
                    error: function(xhr) {
                        $('#submitOrder').html('<i class="fa-solid fa-bolt me-2"></i> Beli Sekarang');
                        var errMsg = (xhr && xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'Terjadi kesalahan, silahkan coba lagi!';
                        Swal.fire({
                            icon: 'error',
                            title: 'Oops...',
                            text: errMsg,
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
