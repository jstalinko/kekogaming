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
                    <small class="text-muted" style="font-size: 0.78rem;">Tarik semua produk dari API VIPayment berdasarkan kategori, filter manual berdasarkan game / product_name &amp; status di tabel, lalu export ke CSV / Excel atau simpan ke database</small>
                </div>
            </div>
        </div>

        <div class="card-body p-3 p-md-4">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="kategori" class="form-label small fw-semibold text-light">Kategori</label>
                    <select name="kategori" id="kategori" class="form-select">
                        <option value="game-streaming">Game &amp; Streaming</option>
                        <option value="prepaid">Prepaid</option>
                        <option value="postpaid">Postpaid</option>
                        <option value="sosmed">Social Media</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="price_tier" class="form-label small fw-semibold text-light">Tier Cost Price (API)</label>
                    <select id="price_tier" class="form-select" onchange="recalculateAndRender()">
                        <option value="special" selected>Special (Default)</option>
                        <option value="premium">Premium</option>
                        <option value="basic">Basic</option>
                    </select>
                </div>
            </div>

            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="harga" class="form-label small fw-semibold text-light">Markup Price (%)</label>
                    <div class="input-group">
                        <input type="number" step="any" name="harga" id="harga" class="form-control" placeholder="Contoh: 10" oninput="recalculateAndRender()">
                        <span class="input-group-text">+%</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="reseller_markup" class="form-label small fw-semibold text-light">Markup Reseller (%)</label>
                    <div class="input-group">
                        <input type="number" step="any" name="reseller_markup" id="reseller_markup" class="form-control" placeholder="Kosong = Price - 5%" oninput="recalculateAndRender()">
                        <span class="input-group-text">+%</span>
                    </div>
                </div>
                <div class="col-md-4">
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
                    <small class="text-muted" id="apiSummaryText" style="font-size: 0.78rem;">Klik "Get Product from API" untuk memuat seluruh daftar produk</small>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" id="btnExportCsv" class="btn btn-sm btn-outline-info px-3" onclick="exportApiProducts('csv')" title="Hanya export produk berstatus available" disabled>
                    <i class="fa-solid fa-file-csv me-1"></i> Export CSV <span id="exportCsvCount" class="badge bg-info text-dark ms-1 d-none">0</span>
                </button>
                <button type="button" id="btnExportExcel" class="btn btn-sm btn-success px-3" onclick="exportApiProducts('xlsx')" title="Hanya export produk berstatus available" disabled>
                    <i class="fa-solid fa-file-excel me-1"></i> Export Excel <span id="exportExcelCount" class="badge bg-light text-dark ms-1 d-none">0</span>
                </button>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <!-- Manual Table Filters -->
            <div class="row g-2 align-items-end mb-3 pb-3" style="border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                <div class="col-lg-4 col-md-6">
                    <label for="product_name_filter" class="form-label small fw-semibold text-light mb-1">
                        <i class="fa-solid fa-gamepad text-pink me-1"></i> Filter Game / Product Name
                    </label>
                    <select id="product_name_filter" class="form-select form-select-sm" onchange="applyTableFilters()" disabled>
                        <option value="">Semua Game / Product Name</option>
                    </select>
                </div>
                <div class="col-lg-4 col-md-6">
                    <label for="product_name_search" class="form-label small fw-semibold text-light mb-1">
                        <i class="fa-solid fa-filter text-pink me-1"></i> Cari Manual Game / Product Name
                    </label>
                    <input type="text" id="product_name_search" class="form-control form-control-sm" placeholder="Ketik game / product_name (misal: Mobile Legends)..." oninput="applyTableFilters()" disabled>
                </div>
                <div class="col-lg-2 col-md-6">
                    <label for="status_filter" class="form-label small fw-semibold text-light mb-1">Status</label>
                    <select id="status_filter" class="form-select form-select-sm" onchange="applyTableFilters()">
                        <option value="all">Semua Status</option>
                        <option value="available">available</option>
                        <option value="empty">empty</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-6">
                    <button type="button" id="btnResetFilter" class="btn btn-sm btn-outline-danger w-100" onclick="resetTableFilters()" disabled>
                        <i class="fa-solid fa-rotate-left me-1"></i> Reset Filter
                    </button>
                </div>
            </div>

            <div class="table-responsive">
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
    </div>

    <!-- Hidden Export Form -->
    <form id="exportForm" action="{{ route('adminpanel.products.api.export') }}" method="POST" class="d-none">
        @csrf
        <input type="hidden" name="format" id="export_format">
        <input type="hidden" name="category" id="export_category">
        <input type="hidden" name="filter" id="export_filter">
        <input type="hidden" name="rows" id="export_rows">
    </form>

    <!-- Bulk Import Form -->
    <div class="cyber-step-card" id="result" style="display:none">
        <div class="cyber-step-header">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-file-import"></i></span>
                <div>
                    <h5 class="cyber-step-title">Simpan ke Database (Bulk Import)</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Data produk berstatus <code>available</code> sesuai filter yang diterapkan otomatis disiapkan dalam format bulk</small>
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
        var apiDataTable = null;
        var lastBulkSyncKey = null;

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
                var gameName = (v.game !== undefined && v.game !== null) ? String(v.game) : '';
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
                    game: gameName,
                    product_item: String(productItem),
                    cost_price: costPrice,
                    price: price,
                    reseller_price: resellerPrice,
                    status: status
                };
            });
        }

        function populateProductNameFilter(preserveSelection) {
            var select = $('#product_name_filter');
            var searchInput = $('#product_name_search');
            var currentVal = preserveSelection ? (select.val() || '') : '';
            var counts = {};

            computedApiProducts.forEach(function(row) {
                var key = (row.product_name || row.game || '').trim();
                if (key === '') return;
                counts[key] = (counts[key] || 0) + 1;
            });

            var names = Object.keys(counts).sort(function(a, b) {
                return a.localeCompare(b, undefined, { sensitivity: 'base' });
            });

            select.empty();
            select.append($('<option>', {
                value: '',
                text: 'Semua Game / Product Name (' + names.length + ')'
            }));

            names.forEach(function(name) {
                select.append($('<option>', {
                    value: name,
                    text: name + ' (' + counts[name] + ')'
                }));
            });

            if (preserveSelection && currentVal !== '' && Object.prototype.hasOwnProperty.call(counts, currentVal)) {
                select.val(currentVal);
            } else {
                select.val('');
            }

            var hasAny = computedApiProducts.length > 0;
            select.prop('disabled', !hasAny);
            searchInput.prop('disabled', !hasAny);
            if (!preserveSelection) {
                searchInput.val('');
            }
        }

        function getBaseFilteredProducts() {
            var selectedName = ($('#product_name_filter').val() || '').trim();
            var nameSearchRaw = ($('#product_name_search').val() || '').trim().toLowerCase();
            var nameTokens = nameSearchRaw !== '' ? nameSearchRaw.split(/\s+/) : [];
            var statusFilter = $('#status_filter').val() || 'all';

            return computedApiProducts.filter(function(row) {
                if (selectedName !== '') {
                    var rowName = (row.product_name || '').trim();
                    var rowGame = (row.game || '').trim();
                    if (rowName !== selectedName && rowGame !== selectedName) {
                        return false;
                    }
                }

                if (nameTokens.length > 0) {
                    var nameHay = ((row.product_name || '') + ' ' + (row.game || '')).toLowerCase();
                    for (var i = 0; i < nameTokens.length; i++) {
                        if (nameHay.indexOf(nameTokens[i]) === -1) {
                            return false;
                        }
                    }
                }

                if (statusFilter !== 'all' && row.status.toLowerCase() !== statusFilter.toLowerCase()) {
                    return false;
                }

                return true;
            });
        }

        function toExportRow(row) {
            return {
                product_code: row.product_code,
                product_name: row.product_name,
                product_item: row.product_item,
                cost_price: row.cost_price,
                price: row.price,
                reseller_price: row.reseller_price,
                status: row.status
            };
        }

        function getFilteredProducts() {
            if (apiDataTable && $.fn.DataTable.isDataTable('#apiProductTable')) {
                return apiDataTable
                    .rows({ search: 'applied', order: 'applied' })
                    .data()
                    .toArray()
                    .map(toExportRow);
            }
            return getBaseFilteredProducts().map(toExportRow);
        }

        function getAvailableExportProducts() {
            return getFilteredProducts().filter(function(row) {
                return String(row.status || '').trim().toLowerCase() === 'available';
            });
        }

        function hasActiveFilters() {
            var selectedName = ($('#product_name_filter').val() || '').trim();
            var nameSearch = ($('#product_name_search').val() || '').trim();
            var statusFilter = $('#status_filter').val() || 'all';
            var dtSearch = (apiDataTable && $.fn.DataTable.isDataTable('#apiProductTable'))
                ? (apiDataTable.search() || '').trim()
                : '';
            return selectedName !== '' || nameSearch !== '' || statusFilter !== 'all' || dtSearch !== '';
        }

        function getActiveFilterSlug() {
            var parts = [];
            var selectedName = ($('#product_name_filter').val() || '').trim();
            var nameSearch = ($('#product_name_search').val() || '').trim();
            var statusFilter = $('#status_filter').val() || 'all';
            var dtSearch = (apiDataTable && $.fn.DataTable.isDataTable('#apiProductTable'))
                ? (apiDataTable.search() || '').trim()
                : '';

            if (selectedName !== '') parts.push(selectedName);
            if (nameSearch !== '' && nameSearch.toLowerCase() !== selectedName.toLowerCase()) parts.push(nameSearch);
            if (statusFilter !== 'all') parts.push(statusFilter);
            if (dtSearch !== '') parts.push(dtSearch);

            return parts.join('-');
        }

        function syncBulkTextarea(rows) {
            var sourceRows = Array.isArray(rows) ? rows : getFilteredProducts();
            var bulkLines = [];
            sourceRows.forEach(function(row) {
                if (String(row.status).toLowerCase() === 'empty') {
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

        function updateFilteredState(forceBulkSync) {
            var filteredRows = getFilteredProducts();
            var totalCount = computedApiProducts.length;
            var filteredCount = filteredRows.length;

            var availableCount = 0;
            var emptyCount = 0;
            filteredRows.forEach(function(row) {
                if (String(row.status).toLowerCase() === 'available') {
                    availableCount++;
                } else {
                    emptyCount++;
                }
            });

            var hasExportable = availableCount > 0;
            $('#btnExportCsv').prop('disabled', !hasExportable);
            $('#btnExportExcel').prop('disabled', !hasExportable);
            $('#btnResetFilter').prop('disabled', totalCount === 0 || !hasActiveFilters());

            if (totalCount > 0) {
                $('#exportCsvCount').text(availableCount).removeClass('d-none');
                $('#exportExcelCount').text(availableCount).removeClass('d-none');
            } else {
                $('#exportCsvCount').text('0').addClass('d-none');
                $('#exportExcelCount').text('0').addClass('d-none');
            }

            if (totalCount > 0) {
                var filterBadges = [];
                var selectedName = ($('#product_name_filter').val() || '').trim();
                var nameSearch = ($('#product_name_search').val() || '').trim();
                var statusFilter = $('#status_filter').val() || 'all';
                var dtSearch = (apiDataTable && $.fn.DataTable.isDataTable('#apiProductTable'))
                    ? (apiDataTable.search() || '').trim()
                    : '';

                if (selectedName !== '') filterBadges.push('Game/Product: "' + selectedName + '"');
                if (nameSearch !== '') filterBadges.push('Cari: "' + nameSearch + '"');
                if (statusFilter !== 'all') filterBadges.push('Status: ' + statusFilter);
                if (dtSearch !== '') filterBadges.push('Search: "' + dtSearch + '"');

                var summary = 'Menampilkan ' + filteredCount + ' dari ' + totalCount + ' produk (' + availableCount + ' available, ' + emptyCount + ' empty)';
                if (filterBadges.length > 0) {
                    summary += ' | Filter aktif: ' + filterBadges.join(', ');
                }
                $('#apiSummaryText').text(summary);
            } else {
                $('#apiSummaryText').text('Klik "Get Product from API" untuk memuat seluruh daftar produk');
            }

            var dtSearchKey = (apiDataTable && $.fn.DataTable.isDataTable('#apiProductTable'))
                ? (apiDataTable.search() || '')
                : '';
            var syncKey = [
                $('#product_name_filter').val() || '',
                $('#product_name_search').val() || '',
                $('#status_filter').val() || 'all',
                dtSearchKey,
                filteredCount,
                totalCount
            ].join('|');

            if (forceBulkSync || syncKey !== lastBulkSyncKey) {
                lastBulkSyncKey = syncKey;
                syncBulkTextarea(filteredRows);
            }
        }

        function ensureApiDataTable(rowsToRender) {
            if (apiDataTable && $.fn.DataTable.isDataTable('#apiProductTable')) {
                apiDataTable.clear();
                apiDataTable.rows.add(rowsToRender);
                apiDataTable.draw();
                return;
            }

            if ($.fn.DataTable.isDataTable('#apiProductTable')) {
                $('#apiProductTable').DataTable().destroy();
            }
            $('#apiProductTableBody').empty();

            apiDataTable = $('#apiProductTable').DataTable({
                data: rowsToRender,
                deferRender: true,
                pageLength: 25,
                lengthMenu: [10, 25, 50, 100, 250],
                order: [],
                autoWidth: false,
                columns: [
                    {
                        data: 'product_code',
                        render: function(data, type) {
                            return type === 'display' ? '<code>' + escapeHtml(data) + '</code>' : data;
                        }
                    },
                    {
                        data: 'product_name',
                        className: 'fw-semibold text-white',
                        render: function(data, type) {
                            return type === 'display' ? escapeHtml(data) : data;
                        }
                    },
                    {
                        data: 'product_item',
                        className: 'text-light',
                        render: function(data, type) {
                            return type === 'display' ? escapeHtml(data) : data;
                        }
                    },
                    {
                        data: 'cost_price',
                        className: 'text-muted',
                        render: function(data, type) {
                            return type === 'display' ? formatRupiah(data) : data;
                        }
                    },
                    {
                        data: 'price',
                        className: 'fw-bold text-white',
                        render: function(data, type) {
                            return type === 'display' ? formatRupiah(data) : data;
                        }
                    },
                    {
                        data: 'reseller_price',
                        className: 'fw-bold text-pink-light',
                        render: function(data, type) {
                            return type === 'display' ? formatRupiah(data) : data;
                        }
                    },
                    {
                        data: 'status',
                        render: function(data, type) {
                            if (type === 'display') {
                                var isAvailable = String(data).toLowerCase() === 'available';
                                return isAvailable
                                    ? '<span class="badge rounded-pill bg-success px-3 py-1">' + escapeHtml(data) + '</span>'
                                    : '<span class="badge rounded-pill bg-danger px-3 py-1">' + escapeHtml(data) + '</span>';
                            }
                            return data;
                        }
                    }
                ],
                language: {
                    emptyTable: 'Belum ada data produk dari API.',
                    zeroRecords: 'Tidak ada produk yang cocok dengan filter yang diterapkan.'
                }
            });

            $('#apiProductTable').off('draw.dt.vipFilter').on('draw.dt.vipFilter', function() {
                updateFilteredState(false);
            });
        }

        function renderProductTable(forceBulkSync) {
            var rowsToRender = getBaseFilteredProducts();
            ensureApiDataTable(rowsToRender);
            updateFilteredState(Boolean(forceBulkSync));
        }

        function applyTableFilters() {
            if (rawApiProducts.length === 0) return;
            renderProductTable(false);
        }

        function resetTableFilters() {
            $('#product_name_filter').val('');
            $('#product_name_search').val('');
            $('#status_filter').val('all');
            if (apiDataTable && $.fn.DataTable.isDataTable('#apiProductTable')) {
                apiDataTable.search('');
            }
            if (rawApiProducts.length > 0) {
                renderProductTable(true);
            }
        }

        function recalculateAndRender() {
            if (rawApiProducts.length === 0) return;
            computeProducts();
            populateProductNameFilter(true);
            renderProductTable(true);
        }

        function getProductApi(el) {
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
                beforeSend: function() {
                    btn.prop('disabled', true);
                    btn.html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Loading...');
                },
                success: function(data) {
                    btn.prop('disabled', false);
                    btn.html('<i class="fa-solid fa-cloud-arrow-down me-1"></i> Get Product from API');

                    if (data && data.result) {
                        rawApiProducts = Array.isArray(data.data) ? data.data : [];
                        $('#status_filter').val('all');
                        if (apiDataTable && $.fn.DataTable.isDataTable('#apiProductTable')) {
                            apiDataTable.search('');
                        }
                        computeProducts();
                        populateProductNameFilter(false);
                        renderProductTable(true);
                        if (computedApiProducts.length > 0) {
                            $('#result').show();
                        } else {
                            $('#result').hide();
                            $('#apiSummaryText').text('Tidak ada produk ditemukan untuk kategori ini.');
                        }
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
            var rows = getAvailableExportProducts();
            if (rows.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Data Kosong',
                    text: 'Tidak ada data produk berstatus available untuk diexport sesuai filter yang diterapkan.',
                    background: '#13131d',
                    color: '#fff',
                    confirmButtonColor: '#ff2a85'
                });
                return;
            }

            $('#export_format').val(format);
            $('#export_category').val($('#kategori').val() || 'all');
            $('#export_filter').val(getActiveFilterSlug());
            $('#export_rows').val(JSON.stringify(rows));
            document.getElementById('exportForm').submit();
        }
    </script>
@endsection
