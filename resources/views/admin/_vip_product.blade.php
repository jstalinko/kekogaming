@extends('_lyt.app')

@section('content')
    @if (session('error'))
        <div class="alert alert-danger rounded-3 border-0 mb-3" style="background: rgba(220, 53, 69, 0.2); color: #ff8592;">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
        </div>
    @endif

    <div class="cyber-step-card mb-4">
        <div class="cyber-step-header flex-wrap gap-2">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-bolt"></i></span>
                <div>
                    <h5 class="cyber-step-title">Get API Product</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Tarik daftar layanan dari API VIPayment, lihat tabel harga & status, lalu export ke CSV / Excel atau simpan ke database</small>
                </div>
            </div>
            <button class="btn btn-sm btn-outline-danger rounded-pill px-3" type="button" data-bs-toggle="collapse" data-bs-target="#vipDocsCollapse" aria-expanded="false">
                <i class="fa-solid fa-book me-1"></i> Referensi Filter API
            </button>
        </div>

        <div class="collapse" id="vipDocsCollapse">
            <div class="px-3 px-md-4 pt-3">
                <div class="p-3 rounded-3 small" style="background: rgba(255, 42, 133, 0.07); border: 1px solid rgba(255, 42, 133, 0.25);">
                    <div class="fw-semibold text-white mb-2">
                        <i class="fa-solid fa-circle-info text-pink me-1"></i> Referensi Parameter VIPayment API (<code>ahmdaka06/vipayment-php</code>)
                    </div>
                    <ul class="mb-0 text-light ps-3">
                        <li><strong>Game &amp; Streaming</strong> (<code>game-feature</code>): <code>filter_type</code> = <code>game</code> atau <code>status</code> | contoh <code>filter_value</code>: <code>Mobile Legends A</code>, <code>available</code></li>
                        <li><strong>Prepaid</strong> (<code>prepaid</code>): <code>filter_type</code> = <code>type</code> atau <code>brand</code> | contoh <code>filter_value</code>: <code>pulsa-reguler</code>, <code>paket-internet</code>, <code>TELKOMSEL</code></li>
                        <li><strong>Postpaid</strong> (<code>postpaid</code>): <code>filter_type</code> = <code>type</code> atau <code>brand</code> | contoh <code>filter_value</code>: <code>pascabayar</code>, <code>PLN PASCABAYAR</code></li>
                        <li><strong>Social Media</strong> (<code>social-media</code>): <code>filter_type</code> = <code>category</code> atau <code>status</code> | kosongkan filter untuk semua layanan</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="card-body p-3 p-md-4">
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="kategori" class="form-label small fw-semibold text-light">Kategori</label>
                    <select name="kategori" id="kategori" class="form-select" onchange="updateFilterPlaceholder()">
                        <option value="game-streaming">Game &amp; Streaming</option>
                        <option value="prepaid">Prepaid</option>
                        <option value="postpaid">Postpaid</option>
                        <option value="sosmed">Social Media</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filter_type" class="form-label small fw-semibold text-light">Filter Type</label>
                    <select name="filter_type" id="filter_type" class="form-select">
                        <option value="">Semua (Tanpa Filter)</option>
                        <option value="brand">BRAND</option>
                        <option value="type">TYPE</option>
                        <option value="game">GAME</option>
                        <option value="category">CATEGORY</option>
                        <option value="status">STATUS</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filter_value" class="form-label small fw-semibold text-light">Filter Value</label>
                    <input type="text" name="filter_value" id="filter_value" class="form-control" placeholder="Kosongkan untuk semua, misal: Mobile Legends A">
                </div>
            </div>

            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="price_tier" class="form-label small fw-semibold text-light">Tier Cost Price (API)</label>
                    <select id="price_tier" class="form-select" onchange="recalculateAndRender()">
                        <option value="special" selected>Special (Default)</option>
                        <option value="premium">Premium</option>
                        <option value="basic">Basic</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="harga" class="form-label small fw-semibold text-light">Markup Price (%)</label>
                    <div class="input-group">
                        <input type="number" step="any" name="harga" id="harga" class="form-control" placeholder="Contoh: 10" oninput="recalculateAndRender()">
                        <span class="input-group-text">+%</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <label for="reseller_markup" class="form-label small fw-semibold text-light">Markup Reseller (%)</label>
                    <div class="input-group">
                        <input type="number" step="any" name="reseller_markup" id="reseller_markup" class="form-control" placeholder="Kosong = Price - 5%" oninput="recalculateAndRender()">
                        <span class="input-group-text">+%</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <button type="button" id="btnGetApi" class="btn btn-primary w-100 py-2" onclick="getProductApi(this)">
                        <i class="fa-solid fa-cloud-arrow-down me-1"></i> Get Product from API
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- API Products Preview Table & Export -->
    <div class="cyber-step-card mb-4" id="apiTableCard">
        <div class="cyber-step-header flex-wrap gap-2">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-table-list"></i></span>
                <div>
                    <h5 class="cyber-step-title mb-0">VIPayment API Product Table</h5>
                    <small class="text-muted" id="apiSummaryText" style="font-size: 0.78rem;">Klik "Get Product from API" untuk memuat daftar produk</small>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <select id="status_filter" class="form-select form-select-sm" style="width: auto; min-width: 145px;" onchange="renderProductTable()">
                    <option value="all">Semua Status</option>
                    <option value="available">available</option>
                    <option value="empty">empty</option>
                </select>
                <button type="button" id="btnExportCsv" class="btn btn-sm btn-outline-info px-3" onclick="exportApiProducts('csv')" disabled>
                    <i class="fa-solid fa-file-csv me-1"></i> Export CSV
                </button>
                <button type="button" id="btnExportExcel" class="btn btn-sm btn-success px-3" onclick="exportApiProducts('xlsx')" disabled>
                    <i class="fa-solid fa-file-excel me-1"></i> Export Excel
                </button>
            </div>
        </div>
        <div class="card-body p-3 p-md-4 table-responsive">
            <table id="apiProductTable" class="table table-hover align-middle text-white w-100">
                <thead class="table-light">
                    <tr>
                        <th>product_code</th>
                        <th>product_name</th>
                        <th>product_item</th>
                        <th>cost_price</th>
                        <th>price</th>
                        <th>reseller_price</th>
                        <th>status</th>
                    </tr>
                </thead>
                <tbody id="apiProductTableBody"></tbody>
            </table>
        </div>
    </div>

    <!-- Hidden Export Form -->
    <form id="exportForm" action="{{ route('adminpanel.products.api.export') }}" method="POST" class="d-none">
        @csrf
        <input type="hidden" name="format" id="export_format">
        <input type="hidden" name="category" id="export_category">
        <input type="hidden" name="rows" id="export_rows">
    </form>

    <!-- Bulk Import Form -->
    <div class="cyber-step-card" id="result" style="display:none">
        <div class="cyber-step-header">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-file-import"></i></span>
                <div>
                    <h5 class="cyber-step-title">Simpan ke Database (Bulk Import)</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Data produk berstatus <code>available</code> otomatis disiapkan dalam format bulk (maks. 60 baris per simpan)</small>
                </div>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <form action="/adminpanel/products/bulk" method="post">
                @csrf
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="service_id" class="form-label small fw-semibold text-light">Service</label>
                        <select name="service_id" id="service_id" class="form-select">
                            @foreach (\App\Models\Services::all() as $service)
                                <option value="{{ $service->id }}">{{ strtoupper($service->category) }} - {{ $service->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="provider_id" class="form-label small fw-semibold text-light">Provider</label>
                        <select name="provider_id" id="provider_id" class="form-select">
                            @foreach (\App\Models\Providers::all() as $provider)
                                <option value="{{ $provider->id }}">{{ $provider->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="bulk" class="form-label small fw-semibold text-light">Generated Bulk Data (<code>product_code,product_name,product_item,cost_price,price,reseller_price</code>)</label>
                    <textarea name="bulk" id="bulk" cols="30" rows="8" class="form-control"></textarea>
                </div>
                <button type="submit" class="btn btn-primary px-4 py-2">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Product
                </button>
            </form>
        </div>
    </div>
@endsection

@section('js')
    <script>
        var rawApiProducts = [];
        var computedApiProducts = [];

        function updateFilterPlaceholder() {
            var kategori = $('#kategori').val();
            var placeholders = {
                'game-streaming': 'Kosongkan untuk semua, misal: Mobile Legends A',
                'prepaid': 'Kosongkan untuk semua, misal: pulsa-reguler atau TELKOMSEL',
                'postpaid': 'Kosongkan untuk semua, misal: PLN PASCABAYAR',
                'sosmed': 'Kosongkan untuk semua, misal: Instagram Followers'
            };
            $('#filter_value').attr('placeholder', placeholders[kategori] || 'Filter value...');
        }

        function escapeHtml(text) {
            if (text === null || text === undefined) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatRupiah(num) {
            var val = Number(num) || 0;
            return 'Rp. ' + val.toLocaleString('id-ID');
        }

        function resolveCostPrice(item, tier) {
            if (item && item.price !== null && item.price !== undefined) {
                if (typeof item.price === 'object') {
                    var selected = item.price[tier];
                    if (selected === undefined || selected === null || selected === '') {
                        selected = item.price.special ?? item.price.premium ?? item.price.basic ?? 0;
                    }
                    return Math.round(Number(selected) || 0);
                }
                return Math.round(Number(item.price) || 0);
            }
            return 0;
        }

        function computeProducts() {
            var tier = $('#price_tier').val() || 'special';
            var markupRaw = $('#harga').val();
            var resellerMarkupRaw = $('#reseller_markup').val();
            var hasMarkup = markupRaw !== '' && !isNaN(parseFloat(markupRaw));
            var markup = hasMarkup ? parseFloat(markupRaw) : 0;
            var hasResellerMarkup = resellerMarkupRaw !== '' && !isNaN(parseFloat(resellerMarkupRaw));
            var resellerMarkup = hasResellerMarkup ? parseFloat(resellerMarkupRaw) : 0;

            computedApiProducts = rawApiProducts.map(function(v) {
                var code = (v.code !== undefined && v.code !== null && v.code !== '') ? v.code : (v.id ?? '');
                var productName = (v.brand !== undefined && v.brand !== null && v.brand !== '')
                    ? v.brand
                    : (v.game || v.category || v.type || '');
                var productItem = v.name ?? '';
                var costPrice = resolveCostPrice(v, tier);
                var price = hasMarkup
                    ? Math.round(costPrice + (costPrice * markup / 100))
                    : costPrice;
                var resellerPrice = hasResellerMarkup
                    ? Math.round(costPrice + (costPrice * resellerMarkup / 100))
                    : Math.round(price - (price * 0.05));
                var status = (v.status !== undefined && v.status !== null && v.status !== '')
                    ? String(v.status)
                    : 'available';

                return {
                    product_code: String(code),
                    product_name: String(productName),
                    product_item: String(productItem),
                    cost_price: costPrice,
                    price: price,
                    reseller_price: resellerPrice,
                    status: status
                };
            });
        }

        function getFilteredProducts() {
            var statusFilter = $('#status_filter').val() || 'all';
            var searchTerm = '';
            if ($.fn.DataTable.isDataTable('#apiProductTable')) {
                searchTerm = ($('#apiProductTable').DataTable().search() || '').trim().toLowerCase();
            }

            return computedApiProducts.filter(function(row) {
                if (statusFilter !== 'all' && row.status.toLowerCase() !== statusFilter.toLowerCase()) {
                    return false;
                }
                if (searchTerm !== '') {
                    var hay = (
                        row.product_code + ' ' +
                        row.product_name + ' ' +
                        row.product_item + ' ' +
                        row.cost_price + ' ' +
                        row.price + ' ' +
                        row.reseller_price + ' ' +
                        row.status
                    ).toLowerCase();
                    if (hay.indexOf(searchTerm) === -1) {
                        return false;
                    }
                }
                return true;
            });
        }

        function syncBulkTextarea() {
            var bulkLines = [];
            computedApiProducts.forEach(function(row) {
                if (row.status.toLowerCase() === 'empty') {
                    return;
                }
                bulkLines.push(
                    row.product_code + ',' +
                    row.product_name + ',' +
                    row.product_item + ',' +
                    row.cost_price + ',' +
                    row.price + ',' +
                    row.reseller_price
                );
            });
            $('#bulk').val(bulkLines.join('\n'));
        }

        function renderProductTable() {
            var currentSearch = '';
            if ($.fn.DataTable.isDataTable('#apiProductTable')) {
                currentSearch = $('#apiProductTable').DataTable().search() || '';
                $('#apiProductTable').DataTable().destroy();
            }

            var statusFilter = $('#status_filter').val() || 'all';
            var rowsToRender = computedApiProducts.filter(function(row) {
                if (statusFilter === 'all') return true;
                return row.status.toLowerCase() === statusFilter.toLowerCase();
            });

            var availableCount = 0;
            var emptyCount = 0;
            computedApiProducts.forEach(function(row) {
                if (row.status.toLowerCase() === 'available') {
                    availableCount++;
                } else {
                    emptyCount++;
                }
            });

            var html = '';
            rowsToRender.forEach(function(row) {
                var isAvailable = row.status.toLowerCase() === 'available';
                var statusBadge = isAvailable
                    ? '<span class="badge rounded-pill bg-success px-3 py-1">' + escapeHtml(row.status) + '</span>'
                    : '<span class="badge rounded-pill bg-danger px-3 py-1">' + escapeHtml(row.status) + '</span>';

                html += '<tr>'
                    + '<td><code>' + escapeHtml(row.product_code) + '</code></td>'
                    + '<td class="fw-semibold text-white">' + escapeHtml(row.product_name) + '</td>'
                    + '<td class="text-light">' + escapeHtml(row.product_item) + '</td>'
                    + '<td class="text-muted" data-order="' + row.cost_price + '">' + formatRupiah(row.cost_price) + '</td>'
                    + '<td class="fw-bold text-white" data-order="' + row.price + '">' + formatRupiah(row.price) + '</td>'
                    + '<td class="fw-bold text-pink-light" data-order="' + row.reseller_price + '">' + formatRupiah(row.reseller_price) + '</td>'
                    + '<td>' + statusBadge + '</td>'
                    + '</tr>';
            });

            $('#apiProductTableBody').html(html);

            $('#apiProductTable').DataTable({
                pageLength: 25,
                order: [],
                autoWidth: false,
                search: {
                    search: currentSearch
                },
                language: {
                    emptyTable: 'Belum ada data produk dari API.'
                }
            });

            var hasData = rowsToRender.length > 0;
            $('#btnExportCsv').prop('disabled', !hasData);
            $('#btnExportExcel').prop('disabled', !hasData);

            if (computedApiProducts.length > 0) {
                $('#apiSummaryText').text(
                    'Total ' + computedApiProducts.length + ' produk (' + availableCount + ' available, ' + emptyCount + ' empty)'
                );
            } else {
                $('#apiSummaryText').text('Klik "Get Product from API" untuk memuat daftar produk');
            }
        }

        function recalculateAndRender() {
            if (rawApiProducts.length === 0) return;
            computeProducts();
            syncBulkTextarea();
            renderProductTable();
        }

        function getProductApi(el) {
            var filter_type = $('#filter_type').val();
            var filter_value = $('#filter_value').val();
            var kategori = $('#kategori').val();
            var btn = $(el);

            if (!kategori) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Perhatian',
                    text: 'Pilih kategori terlebih dahulu.',
                    background: '#13131d',
                    color: '#fff',
                    confirmButtonColor: '#ff2a85'
                });
                return;
            }

            $.ajax({
                url: '/api/services/' + encodeURIComponent(kategori),
                type: 'GET',
                data: {
                    filter_type: filter_type,
                    filter_value: filter_value
                },
                beforeSend: function() {
                    btn.prop('disabled', true);
                    btn.html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Loading...');
                },
                success: function(data) {
                    btn.prop('disabled', false);
                    btn.html('<i class="fa-solid fa-cloud-arrow-down me-1"></i> Get Product from API');

                    if (data && data.result) {
                        rawApiProducts = Array.isArray(data.data) ? data.data : [];
                        computeProducts();
                        syncBulkTextarea();
                        renderProductTable();
                        $('#result').show();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'API Error',
                            text: (data && data.message) ? data.message : 'Gagal mengambil data dari VIPayment API.',
                            background: '#13131d',
                            color: '#fff',
                            confirmButtonColor: '#ff2a85'
                        });
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false);
                    btn.html('<i class="fa-solid fa-cloud-arrow-down me-1"></i> Get Product from API');
                    var msg = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : ('HTTP Error ' + xhr.status);
                    Swal.fire({
                        icon: 'error',
                        title: 'Request Gagal',
                        text: msg,
                        background: '#13131d',
                        color: '#fff',
                        confirmButtonColor: '#ff2a85'
                    });
                }
            });
        }

        function exportApiProducts(format) {
            var rows = getFilteredProducts();
            if (rows.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Data Kosong',
                    text: 'Tidak ada data produk untuk diexport.',
                    background: '#13131d',
                    color: '#fff',
                    confirmButtonColor: '#ff2a85'
                });
                return;
            }

            $('#export_format').val(format);
            $('#export_category').val($('#kategori').val() || 'all');
            $('#export_rows').val(JSON.stringify(rows));
            document.getElementById('exportForm').submit();
        }
    </script>
@endsection
