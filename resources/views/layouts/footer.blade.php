    <!-- Floating WhatsApp Button -->
    <a class="float-btn" target="_blank" rel="noopener"
        href="https://api.whatsapp.com/send/?phone={{ webSetting()->web_phone }}&text=Hallo+Admin+{{ urlencode(webSetting()->web_name ?? 'BeliItem.com') }}&type=phone_number&app_absent=0"
        title="Hubungi CS WhatsApp">
        <i class="fa-brands fa-whatsapp"></i>
    </a>

    <!-- Cyber Footer -->
    <footer class="cyber-footer text-white pt-5 pb-4 mt-5">
        <div class="container">
            <div class="row g-4 pb-4">
                <div class="col-lg-3 col-md-12">
                    @php
                        $webSetting = \App\Models\Settings::first();
                    @endphp
                    @if ($webSetting && $webSetting->web_logo)
                        <img src="{{ asset('assets/' . $webSetting->web_logo) }}" class="img-fluid mb-3" alt="Logo" style="max-height: 52px;">
                    @else
                        <h4 class="font-cyber fw-bold text-white mb-3">{{ $webSetting?->web_name ?? 'GAME STORE' }}<span class="text-pink">.</span></h4>
                    @endif
                    <p class="text-muted small leading-relaxed mb-3" style="max-width: 420px; line-height: 1.65;">
                        {{ $webSetting?->web_about ?? 'Platform Top Up Game & Voucher Digital termurah, tercepat, dan terpercaya. Proses instan 24 jam nonstop dengan berbagai metode pembayaran lengkap.' }}
                    </p>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <a href="https://instagram.com/{{ webSetting()->sosmed_instagram }}" target="_blank" class="cyber-social-btn" title="Instagram">
                            <i class="fa-brands fa-instagram"></i>
                        </a>
                        <a href="https://api.whatsapp.com/send/?phone={{ webSetting()->web_phone }}&text=&type=phone_number&app_absent=0" target="_blank" class="cyber-social-btn" title="WhatsApp">
                            <i class="fa-brands fa-whatsapp"></i>
                        </a>
                        <a href="mailto:beli.item37@gmail.com" class="cyber-social-btn" title="Email">
                            <i class="fa-solid fa-envelope"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-2 col-md-4 col-6">
                    <h6 class="fw-bold text-white text-uppercase mb-3" style="letter-spacing: 0.8px; font-size: 0.82rem;">
                        <span class="text-pink">#</span> Navigasi
                    </h6>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                        <li><a href="{{ url('/') }}" class="cyber-footer-link"><i class="fa-solid fa-chevron-right fa-2xs text-pink"></i> Beranda</a></li>
                        <li><a href="{{ url('/cek-pesanan') }}" class="cyber-footer-link"><i class="fa-solid fa-chevron-right fa-2xs text-pink"></i> Cek Pesanan</a></li>
                        <li><a href="{{ url('/daftar-harga') }}" class="cyber-footer-link"><i class="fa-solid fa-chevron-right fa-2xs text-pink"></i> Daftar Harga</a></li>
                        <li><a href="{{ url('/leaderboard') }}" class="cyber-footer-link"><i class="fa-solid fa-chevron-right fa-2xs text-pink"></i> Leaderboard</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-4 col-6">
                    <h6 class="fw-bold text-white text-uppercase mb-3" style="letter-spacing: 0.8px; font-size: 0.82rem;">
                        <span class="text-pink">#</span> Informasi
                    </h6>
                    @php
                        $footerPageDefaults = [
                            'kebijakan-privasi' => 'Kebijakan Privasi',
                            'syarat-ketentuan' => 'Syarat Ketentuan',
                            'ketentuan-pengembalian-dana' => 'Ketentuan Pengembalian Dana',
                            'panduan-program-referral' => 'Panduan Program Referral',
                            'panduan-program-reseller' => 'Panduan Program Reseller',
                        ];
                        $footerPages = \App\Models\Posts::where('type', 'page')
                            ->whereIn('slug', array_keys($footerPageDefaults))
                            ->get()
                            ->keyBy('slug');
                    @endphp
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                        @foreach ($footerPageDefaults as $slug => $defaultTitle)
                            <li>
                                <a href="{{ url('/p/' . $slug) }}" class="cyber-footer-link">
                                    <i class="fa-solid fa-chevron-right fa-2xs text-pink"></i> {{ $footerPages->get($slug)?->title ?? $defaultTitle }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="col-lg-2 col-md-4 col-6">
                    <h6 class="fw-bold text-white text-uppercase mb-3" style="letter-spacing: 0.8px; font-size: 0.82rem;">
                        <span class="text-pink">#</span> Game Populer
                    </h6>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                        @foreach (\App\Models\Services::active()->limit(5)->get() as $footer)
                            <li>
                                <a href="{{ url('/order/' . $footer->slug) }}" class="cyber-footer-link">
                                    <i class="fa-solid fa-chevron-right fa-2xs text-pink"></i> {{ $footer->name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="col-lg-2 col-md-12">
                    <h6 class="fw-bold text-white text-uppercase mb-3" style="letter-spacing: 0.8px; font-size: 0.82rem;">
                        <span class="text-pink">#</span> Dukungan
                    </h6>
                    <div class="p-3 rounded-3" style="background: rgba(255, 42, 133, 0.06); border: 1px solid rgba(255, 42, 133, 0.2);">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge rounded-pill bg-primary">24/7 ONLINE</span>
                        </div>
                        <p class="small text-muted mb-2" style="font-size: 0.78rem;">Transaksi diproses otomatis oleh sistem dalam hitungan detik.</p>
                        <a href="https://api.whatsapp.com/send/?phone={{ webSetting()->web_phone }}&text=Hallo+Admin&type=phone_number&app_absent=0"
                            target="_blank" class="text-pink-light text-decoration-none small fw-bold">
                            <i class="fa-solid fa-headset me-1"></i> Bantuan CS
                        </a>
                    </div>
                </div>
            </div>

            <div class="border-top pt-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2"
                style="border-color: rgba(255,255,255,0.08) !important;">
                <p class="text-muted small mb-0">
                    &copy; {{ date('Y') }}
                    <span class="text-white fw-semibold">
                        @if ($webSetting && $webSetting->web_name != null)
                            {{ $webSetting->web_name }}
                        @else
                            Game Store
                        @endif
                    </span>. All rights reserved.
                </p>
                <div class="d-flex align-items-center gap-3 small text-muted">
                    <span><i class="fa-solid fa-bolt text-pink me-1"></i> Instant Delivery</span>
                    <span><i class="fa-solid fa-shield-halved text-pink me-1"></i> 100% Legal & Aman</span>
                </div>
            </div>
        </div>

        <!-- Live Purchase Toast Notifications -->
        <div class="toast-container position-fixed bottom-0 start-0 p-3 d-none d-md-block" style="z-index: 1040;">
            @foreach (\App\Models\Orders::orderBy('id', 'desc')->limit(10)->get() as $or)
                <div class="toast cyber-toast" role="alert" aria-live="assertive" aria-atomic="true">
                    <div class="toast-header">
                        <img src="{{ $or->product?->service?->image }}" style="width:26px; height:26px; object-fit:cover;" class="rounded me-2" alt="Notification">
                        <strong class="me-auto text-white small">{{ $or->product?->service?->name ?? ' tidak tersedia' }}</strong>
                        <small class="text-pink-light" style="font-size: 0.72rem;">{{ $or->created_at->diffForHumans() }}</small>
                        <button type="button" class="btn-close ms-2" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                    <div class="toast-body small text-light">
                        <span class="text-pink fw-semibold">{{ sensor($or?->phone) }}</span> telah membeli
                        <span class="fw-semibold text-white">{{ $or->product?->item ?? 'Produk sudah tidak tersedia' }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </footer>

    <!-- Scripts -->
    <script src="{{ asset('assets/backend/plugins/bower_components/jquery/dist/jquery.min.js') }}"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            setTimeout(function() {
                $(".preloader").fadeOut("fast");
            }, 400);
        });
    </script>
    <script src="{{ asset('assets/frontend/js/bootstrap.bundle.min.js') }}"></script>

    <!-- FontAwesome -->
    <script src="https://kit.fontawesome.com/7ac3fca741.js" crossorigin="anonymous"></script>
    <script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.1/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: "{{ session('error') }}",
                background: '#13131d',
                color: '#fff',
                confirmButtonColor: '#ff2a85'
            });
        </script>
    @endif
    @if (session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: "{{ session('success') }}",
                background: '#13131d',
                color: '#fff',
                confirmButtonColor: '#ff2a85'
            });
        </script>
    @endif
    @if (session('warning'))
        <script>
            Swal.fire({
                icon: 'warning',
                title: 'Perhatian',
                text: "{{ session('warning') }}",
                background: '#13131d',
                color: '#fff',
                confirmButtonColor: '#ff2a85'
            });
        </script>
    @endif

    @if (!in_array(Route::currentRouteName(), ['payment', 'category', 'leaderboard']))
        <script>
            $(document).ready(function() {
                $('.table').DataTable({
                    responsive: true,
                    order: [
                        [0, 'desc']
                    ]
                });
            });

            var toasts = document.getElementsByClassName('toast');
            var toastList = Array.prototype.slice.call(toasts);

            function recentToast() {
                toastList.forEach(function(toast, index) {
                    setTimeout(() => {
                        new bootstrap.Toast(toast).show();
                    }, 10000 * index);
                });
            }
            recentToast();
            setInterval(() => {
                recentToast();
            }, 10000 * toastList.length);
        </script>
    @endif

    <script>
        function search() {
            var searchVal = $('#search').val();
            if (!searchVal || searchVal.trim().length < 1) {
                $('#search-result').html('<div class="text-center py-4 text-muted small"><i class="fa-solid fa-magnifying-glass text-pink mb-2 fs-5 d-block"></i>Ketik nama game untuk mencari...</div>');
                return;
            }
            $.ajax({
                url: "/api/search?q=" + encodeURIComponent(searchVal),
                type: "GET",
                success: function(data) {
                    if (data.length >= 1) {
                        var searchTemplates = '';
                        data.forEach(element => {
                            searchTemplates += `
                            <a href="/order/${element.slug}" class="text-decoration-none d-block mb-2">
                                <div class="cyber-popular-card">
                                    <img src="${element.image}" alt="${element.name}">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1 fw-bold text-white">${element.name}</h6>
                                        <span class="badge rounded-pill" style="background:rgba(255,42,133,0.18); color:#ff7ab8; font-size:0.7rem;">${element.category.toUpperCase()}</span>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-pink me-2"></i>
                                </div>
                            </a>`;
                        });
                        $('#search-result').html(searchTemplates);
                    } else {
                        $('#search-result').html('<div class="text-center py-4"><h6 class="text-danger mb-1"><i class="fa-solid fa-circle-exclamation me-1"></i> Produk tidak ditemukan</h6><small class="text-muted">Coba gunakan kata kunci lain</small></div>');
                    }
                }
            });
        }
    </script>

    @yield('js')
</body>

</html>
