@extends('_lyt.app')

@section('content')
    @if (session('success'))
        <div class="alert alert-success rounded-3 border-0 mb-3" style="background: rgba(25, 135, 84, 0.2); color: #75b798;">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger rounded-3 border-0 mb-3" style="background: rgba(220, 53, 69, 0.2); color: #ea868f;">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
        </div>
    @endif

    <form action="/adminpanel/websetting" method="post" enctype="multipart/form-data">
        @csrf
        <!-- General Web Settings Card -->
        <div class="cyber-step-card mb-4">
            <div class="cyber-step-header">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa-solid fa-sliders"></i></span>
                    <div>
                        <h5 class="cyber-step-title">Konfigurasi Website (Web Setting)</h5>
                        <small class="text-muted" style="font-size: 0.78rem;">Atur identitas brand, kontak, media sosial, dan metadata SEO</small>
                    </div>
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-light">Web Logo</label>
                        <input type="file" name="web_logo" id="web_logo" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-light">Web Icon (Favicon)</label>
                        <input type="file" name="web_icon" id="web_icon" class="form-control">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-light">Web Name</label>
                        <input type="text" value="{{ $websetting->web_name }}" name="web_name" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-light">Web Title</label>
                        <input type="text" value="{{ $websetting->web_title }}" name="web_title" class="form-control">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-light">Web Phone (WhatsApp)</label>
                        <input type="text" value="{{ $websetting->web_phone }}" name="web_phone" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-light">Web Email</label>
                        <input type="text" value="{{ $websetting->web_email }}" name="web_email" class="form-control">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-light">About Website</label>
                    <textarea name="web_about" rows="3" class="form-control">{{ $websetting->web_about }}</textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-light"><i class="fa-brands fa-facebook text-pink me-1"></i>Facebook</label>
                        <input type="text" value="{{ $websetting->sosmed_facebook }}" name="sosmed_facebook" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-light"><i class="fa-brands fa-instagram text-pink me-1"></i>Instagram</label>
                        <input type="text" value="{{ $websetting->sosmed_instagram }}" name="sosmed_instagram" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-light"><i class="fa-brands fa-twitter text-pink me-1"></i>Twitter</label>
                        <input type="text" value="{{ $websetting->sosmed_twitter }}" name="sosmed_twitter" class="form-control">
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-light">Meta Title (SEO)</label>
                        <input type="text" value="{{ $websetting->meta_title }}" name="meta_title" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-light">Meta Description (SEO)</label>
                        <input type="text" value="{{ $websetting->meta_description }}" name="meta_description" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-light">Meta Keyword (SEO)</label>
                        <input type="text" value="{{ $websetting->meta_keyword }}" name="meta_keyword" class="form-control">
                    </div>
                </div>
            </div>
        </div>

        <!-- Slider Banner Management Card -->
        @php
            $banners = getWebBanners();
        @endphp
        <div class="cyber-step-card mb-4">
            <div class="cyber-step-header flex-wrap gap-2">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa-solid fa-images"></i></span>
                    <div>
                        <h5 class="cyber-step-title">Pengaturan Slider Banner (Halaman Depan)</h5>
                        <small class="text-muted" style="font-size: 0.78rem;">Kelola gambar slide carousel utama, link tujuan, atau tambah slide baru (tersimpan di <code>storage/app/banners.json</code>)</small>
                    </div>
                </div>
                <span class="badge rounded-pill" style="background: rgba(255,42,133,0.16); color: #ff7ab8;">
                    {{ count($banners) }} Slide Aktif
                </span>
            </div>
            <div class="card-body p-3 p-md-4">
                <input type="hidden" name="banners_submitted" value="1">
                @if (count($banners) > 0)
                    <div class="row g-3 mb-4">
                        @foreach ($banners as $idx => $banner)
                            <div class="col-lg-4 col-md-6">
                                <div class="p-3 rounded-4 h-100 d-flex flex-column justify-content-between"
                                    style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255, 42, 133, 0.25);">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge rounded-pill bg-primary">Slide #{{ $idx + 1 }}</span>
                                            <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2"
                                                onclick="deleteBanner({{ $idx }})" title="Hapus Slide #{{ $idx + 1 }}">
                                                <i class="fa-solid fa-trash me-1"></i>Hapus
                                            </button>
                                        </div>

                                        <input type="hidden" name="existing_banners[{{ $idx }}]" value="{{ $banner['image'] }}">

                                        <div class="rounded-3 overflow-hidden mb-3" style="height: 130px; background: #090910; border: 1px solid rgba(255,255,255,0.08);">
                                            <img src="{{ asset($banner['image']) }}" alt="{{ $banner['title'] ?? 'Banner' }}"
                                                class="w-100 h-100" style="object-fit: cover;">
                                        </div>

                                        <div class="mb-2">
                                            <label class="form-label small text-muted mb-1">Ganti Gambar Slide #{{ $idx + 1 }}</label>
                                            <input type="file" name="replace_banners[{{ $idx }}]" accept="image/*" class="form-control form-control-sm banner-auto-compress">
                                            <div class="banner-compress-status small text-pink-light mt-1" style="font-size: 0.72rem;"></div>
                                        </div>

                                        <div class="mb-2">
                                            <label class="form-label small text-muted mb-1">Judul / Alt Slide</label>
                                            <input type="text" name="banner_titles[{{ $idx }}]" value="{{ $banner['title'] ?? 'Banner ' . ($idx + 1) }}"
                                                class="form-control form-control-sm" placeholder="Contoh: Promo Diamond MLBB">
                                        </div>

                                        <div>
                                            <label class="form-label small text-muted mb-1">Link Tujuan (Opsional)</label>
                                            <input type="text" name="banner_urls[{{ $idx }}]" value="{{ $banner['url'] ?? '' }}"
                                                class="form-control form-control-sm" placeholder="Contoh: /order/mobile-legends">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-4 mb-4 rounded-4" style="background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.12);">
                        <i class="fa-solid fa-images text-pink fs-3 mb-2 d-block"></i>
                        <p class="text-muted small mb-0">Belum ada slide banner aktif. Upload gambar banner baru di bawah ini.</p>
                    </div>
                @endif

                <!-- Add New Banner Slide Box -->
                <div class="p-3 p-md-4 rounded-4" style="background: rgba(255, 42, 133, 0.05); border: 1px dashed rgba(255, 42, 133, 0.35);">
                    <h6 class="fw-bold text-white mb-2">
                        <i class="fa-solid fa-circle-plus text-pink me-1"></i> Tambah Slide Banner Baru
                    </h6>
                    <p class="text-muted small mb-3">Pilih satu atau beberapa file gambar sekaligus lalu klik tombol Upload &amp; Simpan Banner. Gambar berukuran &ge; 2MB akan otomatis dikompres hingga 50%.</p>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold text-light">Upload Gambar Banner Baru</label>
                            <input type="file" name="new_banners[]" accept="image/*" multiple class="form-control banner-auto-compress">
                            <div class="banner-compress-status small text-pink-light mt-1" style="font-size: 0.72rem;"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-light">Judul Banner Baru (Opsional)</label>
                            <input type="text" name="new_banner_title" class="form-control" placeholder="Promo Spesial">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-light">Link Tujuan (Opsional)</label>
                            <input type="text" name="new_banner_url" class="form-control" placeholder="/order/valorant">
                        </div>
                    </div>
                    <div class="mt-3 d-flex justify-content-end">
                        <button type="submit" formaction="{{ url('/adminpanel/websetting/banner/save') }}" class="btn btn-primary px-4">
                            <i class="fa-solid fa-cloud-arrow-up me-2"></i>Upload &amp; Simpan Banner
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Maintenance Mode & Whitelist IP Card -->
        @php
            $mtConfig = getMaintenanceConfig();
            $myIp = getClientIpAddress();
        @endphp
        <div class="cyber-step-card mb-4">
            <div class="cyber-step-header flex-wrap gap-2">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa-solid fa-screwdriver-wrench"></i></span>
                    <div>
                        <h5 class="cyber-step-title">Pengaturan Mode Maintenance & Whitelist IP</h5>
                        <small class="text-muted" style="font-size: 0.78rem;">Aktifkan overlay transparan maintenance di halaman depan dan atur daftar IP yang diizinkan mengakses penuh</small>
                    </div>
                </div>
                <div class="form-check form-switch d-flex align-items-center gap-2 mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="maintenance_enabled"
                        name="maintenance_enabled" value="1" style="width: 3rem; height: 1.5rem; cursor: pointer;"
                        {{ !empty($mtConfig['enabled']) ? 'checked' : '' }}>
                    <label class="form-check-label fw-bold {{ !empty($mtConfig['enabled']) ? 'text-pink-light' : 'text-muted' }}"
                        for="maintenance_enabled" id="mtStatusLabel" style="cursor: pointer;">
                        {{ !empty($mtConfig['enabled']) ? 'MAINTENANCE ON' : 'MAINTENANCE OFF' }}
                    </label>
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-1">
                            <label for="maintenance_whitelist_ips" class="form-label small fw-semibold text-light mb-0">
                                Whitelist IP (Bypass Maintenance)
                            </label>
                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 0.75rem;"
                                onclick="addMyIpToWhitelist('{{ $myIp }}')">
                                <i class="fa-solid fa-plus text-pink me-1"></i>Tambah IP Saya ({{ $myIp }})
                            </button>
                        </div>
                        <textarea name="maintenance_whitelist_ips" id="maintenance_whitelist_ips" rows="4" class="form-control"
                            placeholder="Pisahkan dengan koma atau baris baru, contoh: 127.0.0.1, 103.120.10.1">{{ $mtConfig['whitelist_ips'] ?? '' }}</textarea>
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                            * Pengunjung dengan IP di dalam daftar ini tetap dapat mengakses website secara normal tanpa terhalang layar maintenance.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label for="maintenance_message" class="form-label small fw-semibold text-light mb-1">
                            Pesan Tampilan Maintenance
                        </label>
                        <textarea name="maintenance_message" id="maintenance_message" rows="4" class="form-control"
                            placeholder="Masukkan pesan informasi maintenance untuk pengunjung...">{{ $mtConfig['message'] ?? '' }}</textarea>
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                            * Pesan ini ditampilkan di tengah overlay transparan di atas halaman website saat mode maintenance menyala.
                        </small>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary w-100 py-3 fs-6">
                        <i class="fa-solid fa-floppy-disk me-2"></i> Simpan Semua Pengaturan Website
                    </button>
                </div>
            </div>
        </div>
    </form>

    <form id="deleteBannerForm" action="{{ url('/adminpanel/websetting/banner/delete') }}" method="POST" class="d-none">
        @csrf
        <input type="hidden" name="index" id="deleteBannerIndex">
    </form>

    <script>
        (function() {
            var TWO_MB = 2 * 1024 * 1024;
            var activeCompressCount = 0;

            function formatMb(bytes) {
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            }

            function setSubmitDisabled(disabled) {
                var buttons = document.querySelectorAll('form[action$="/adminpanel/websetting"] button[type="submit"]');
                buttons.forEach(function(btn) {
                    btn.disabled = disabled;
                });
            }

            function canvasToBlobAsync(canvas, mime, quality) {
                return new Promise(function(resolve) {
                    canvas.toBlob(function(blob) {
                        resolve(blob);
                    }, mime, quality);
                });
            }

            function loadImageFromFile(file) {
                return new Promise(function(resolve, reject) {
                    var url = URL.createObjectURL(file);
                    var img = new Image();
                    img.onload = function() {
                        URL.revokeObjectURL(url);
                        resolve(img);
                    };
                    img.onerror = function(err) {
                        URL.revokeObjectURL(url);
                        reject(err);
                    };
                    img.src = url;
                });
            }

            async function compressImageToHalf(file) {
                var img = await loadImageFromFile(file);
                var width = img.naturalWidth || img.width;
                var height = img.naturalHeight || img.height;
                var targetBytes = Math.floor(file.size * 0.5);
                var canvas = document.createElement('canvas');
                var ctx = canvas.getContext('2d');
                var mime = 'image/webp';
                var ext = 'webp';

                // Check webp support in canvas
                canvas.width = 1;
                canvas.height = 1;
                if (canvas.toDataURL('image/webp').indexOf('data:image/webp') !== 0) {
                    mime = 'image/jpeg';
                    ext = 'jpg';
                }

                var bestBlob = null;
                var curW = width;
                var curH = height;

                for (var attempt = 0; attempt < 6; attempt++) {
                    canvas.width = curW;
                    canvas.height = curH;
                    if (mime === 'image/jpeg') {
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(0, 0, curW, curH);
                    } else {
                        ctx.clearRect(0, 0, curW, curH);
                    }
                    ctx.drawImage(img, 0, 0, curW, curH);

                    var blob = await canvasToBlobAsync(canvas, mime, 0.5);
                    if (!blob) {
                        break;
                    }
                    if (!bestBlob || blob.size < bestBlob.size) {
                        bestBlob = blob;
                    }
                    if (blob.size <= targetBytes && blob.size < TWO_MB) {
                        break;
                    }

                    var nextW = Math.max(1, Math.round(curW * 0.75));
                    var nextH = Math.max(1, Math.round(curH * 0.75));
                    if (nextW === curW && nextH === curH) {
                        break;
                    }
                    curW = nextW;
                    curH = nextH;
                }

                if (!bestBlob || bestBlob.size >= file.size) {
                    return file;
                }

                var baseName = file.name.replace(/\.[^.]+$/, '');
                return new File([bestBlob], baseName + '.' + ext, {
                    type: mime,
                    lastModified: Date.now()
                });
            }

            document.querySelectorAll('.banner-auto-compress').forEach(function(input) {
                input.addEventListener('change', async function() {
                    var files = Array.prototype.slice.call(this.files || []);
                    var statusEl = this.parentElement.querySelector('.banner-compress-status');
                    if (statusEl) {
                        statusEl.textContent = '';
                    }
                    if (!files.length) {
                        return;
                    }

                    var needsCompression = files.some(function(f) {
                        return f.size >= TWO_MB && f.type && f.type.indexOf('image/') === 0;
                    });
                    if (!needsCompression) {
                        return;
                    }

                    activeCompressCount++;
                    setSubmitDisabled(true);
                    if (statusEl) {
                        statusEl.textContent = 'Mengompres gambar >= 2MB ke 50%...';
                    }

                    try {
                        var dt = new DataTransfer();
                        var summaries = [];

                        for (var i = 0; i < files.length; i++) {
                            var orig = files[i];
                            if (orig.size >= TWO_MB && orig.type && orig.type.indexOf('image/') === 0) {
                                var compressed = await compressImageToHalf(orig);
                                dt.items.add(compressed);
                                summaries.push(orig.name + ' (' + formatMb(orig.size) + ' → ' + formatMb(compressed.size) + ')');
                            } else {
                                dt.items.add(orig);
                            }
                        }

                        this.files = dt.files;
                        if (statusEl && summaries.length) {
                            statusEl.textContent = 'Auto-compress 50%: ' + summaries.join(', ');
                        }
                    } catch (e) {
                        if (statusEl) {
                            statusEl.textContent = '';
                        }
                    } finally {
                        activeCompressCount = Math.max(0, activeCompressCount - 1);
                        if (activeCompressCount === 0) {
                            setSubmitDisabled(false);
                        }
                    }
                });
            });
        })();

        function deleteBanner(index) {
            document.getElementById('deleteBannerIndex').value = index;
            document.getElementById('deleteBannerForm').submit();
        }
        function addMyIpToWhitelist(ip) {
            var el = document.getElementById('maintenance_whitelist_ips');
            var current = el.value.trim();
            var list = current ? current.split(/[\s,]+/) : [];
            if (list.indexOf(ip) === -1) {
                el.value = current ? (current + ', ' + ip) : ip;
            }
        }
        document.getElementById('maintenance_enabled')?.addEventListener('change', function() {
            var lbl = document.getElementById('mtStatusLabel');
            if (this.checked) {
                lbl.textContent = 'MAINTENANCE ON';
                lbl.classList.remove('text-muted');
                lbl.classList.add('text-pink-light');
            } else {
                lbl.textContent = 'MAINTENANCE OFF';
                lbl.classList.remove('text-pink-light');
                lbl.classList.add('text-muted');
            }
        });
    </script>
@endsection
