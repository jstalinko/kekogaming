@extends('_lyt.app')

@section('content')
    <style>
        .products-bulk-bar {
            background: rgba(255, 255, 255, 0.025);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
            padding: 0.85rem 1rem;
            margin-bottom: 1rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .products-bulk-bar.has-selection {
            background: rgba(255, 42, 133, 0.08);
            border-color: rgba(255, 42, 133, 0.45);
            box-shadow: 0 0 20px rgba(255, 42, 133, 0.12);
        }

        .product-check-input {
            width: 1.1rem;
            height: 1.1rem;
            cursor: pointer;
            background-color: #161624;
            border: 1px solid rgba(255, 255, 255, 0.28);
        }

        .product-check-input:checked,
        .product-check-input:indeterminate {
            background-color: #ff2a85;
            border-color: #ff2a85;
        }

        #productsTable tbody tr.product-row-selected > td {
            background-color: rgba(255, 42, 133, 0.1) !important;
        }
    </style>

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

    @if ($errors->any())
        <div class="alert alert-danger rounded-3 border-0 mb-3" style="background: rgba(220, 53, 69, 0.2); color: #ea868f;">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ $errors->first() }}
        </div>
    @endif

    <div class="row g-4 mb-4">
        <!-- Delete Product per Service -->
        <div class="col-lg-5">
            <div class="cyber-step-card h-100 mb-0">
                <div class="cyber-step-header">
                    <div class="cyber-step-title-group">
                        <span class="cyber-step-number"><i class="fa-solid fa-trash-can"></i></span>
                        <div>
                            <h5 class="cyber-step-title">Hapus Produk per-Service</h5>
                            <small class="text-muted" style="font-size: 0.76rem;">Kosongkan produk pada kategori layanan tertentu</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-3 p-md-4">
                    <form action="/adminpanel/products/deletecat" method="POST">
                        @csrf
                        <label class="form-label small fw-semibold text-light">Pilih Layanan</label>
                        <div class="row g-2">
                            <div class="col-8">
                                <select name="service_id" class="form-select">
                                    @foreach (\App\Models\Services::all() as $service)
                                        <option value="{{ $service->id }}">
                                            {{ $service->name }} ({{ $service?->products->count() }} Products)
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-4">
                                <button type="submit" class="btn btn-danger w-100 h-100 rounded-3">
                                    <i class="fa fa-trash me-1"></i> Delete
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Refresh Product via API -->
        <div class="col-lg-7">
            <div class="cyber-step-card h-100 mb-0">
                <div class="cyber-step-header">
                    <div class="cyber-step-title-group">
                        <span class="cyber-step-number"><i class="fa-solid fa-arrows-rotate"></i></span>
                        <div>
                            <h5 class="cyber-step-title">Refresh Harga & Produk</h5>
                            <small class="text-muted" style="font-size: 0.76rem;">Sinkronisasi otomatis produk dari provider</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-3 p-md-4">
                    <div class="alert alert-success mb-3" id="msg" style="display: none"></div>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-light">Service</label>
                            <select name="service_id" id="service_id" class="form-select">
                                @foreach (\App\Models\Services::all() as $service)
                                    <option value="{{ $service->id }}">
                                        {{ $service->name }} ({{ $service?->products->count() }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-light">Nama Produk Provider</label>
                            <input type="text" name="category" id="category" class="form-control"
                                placeholder="ex: Mobile Legends A">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold text-light">Margin %</label>
                            <input type="number" name="percent" id="percent" class="form-control" placeholder="+ %">
                        </div>
                        <div class="col-md-2">
                            <button type="button" id="refreshBtn" class="btn btn-primary w-100 py-2">
                                <i class="fa fa-sync"></i> Sync
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- All Products Table -->
    <div class="cyber-step-card">
        <div class="cyber-step-header flex-wrap gap-2">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-gem"></i></span>
                <div>
                    <h5 class="cyber-step-title">All Products</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Daftar seluruh item nominal top up</small>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <select id="filter_service_id" class="form-select form-select-sm" style="width: auto; min-width: 210px;" onchange="filterProductsByService(this.value)" aria-label="Filter by Services">
                    <option value="">Semua Services</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}" {{ (string) ($selectedServiceId ?? '') === (string) $service->id ? 'selected' : '' }}>
                            {{ $service->name }} ({{ $service->products_count }})
                        </option>
                    @endforeach
                </select>
                <a href="{{ route('adminpanel.products.add') }}" class="btn btn-sm btn-primary px-3">
                    <i class="fa fa-plus me-1"></i> Add Product
                </a>
                <a href="{{ route('adminpanel.products.addapi') }}" class="btn btn-sm btn-outline-danger px-3">
                    <i class="fa fa-bolt text-pink me-1"></i> Get API Product
                </a>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <!-- Bulk Delete Bar -->
            <div id="productsBulkBar" class="products-bulk-bar d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge rounded-pill px-3 py-2" style="background: rgba(255, 42, 133, 0.18); color: #ff7ab8; border: 1px solid rgba(255, 42, 133, 0.35);">
                        <i class="fa-solid fa-check-double me-1"></i>
                        <span id="selectedProductsCount">0</span> produk dipilih
                    </span>
                    <button type="button" id="btnSelectAllProducts" class="btn btn-sm btn-outline-light rounded-pill px-3" style="border-color: rgba(255,255,255,0.2);">
                        <i class="fa-solid fa-list-check me-1"></i>Pilih Semua
                    </button>
                    <button type="button" id="btnClearProductSelection" class="btn btn-sm btn-outline-secondary rounded-pill px-3 d-none">
                        <i class="fa-solid fa-xmark me-1"></i>Batal Pilih
                    </button>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" id="btnBulkDeleteProducts" class="btn btn-sm btn-danger rounded-pill px-3" disabled>
                        <i class="fa-solid fa-trash me-1"></i>Hapus Terpilih
                    </button>
                </div>
            </div>

            <form id="bulkDeleteProductsForm" method="POST" action="{{ route('adminpanel.products.bulk_delete') }}" class="d-none">
                @csrf
                @if (!empty($selectedServiceId))
                    <input type="hidden" name="service_id" value="{{ $selectedServiceId }}">
                @endif
                <div id="bulkProductIdsContainer"></div>
            </form>

            <div class="table-responsive">
                <table id="productsTable" class="table table-hover align-middle text-white">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 42px;" class="text-center">
                                <input type="checkbox" class="form-check-input product-check-input" id="selectAllProducts" aria-label="Pilih semua produk di halaman ini" title="Pilih semua di halaman ini">
                            </th>
                            <th>#</th>
                            <th>Services - Product</th>
                            <th>Price (Cost / Sell / Reseller)</th>
                            <th>Provider</th>
                            <th>Date</th>
                            <th>Last Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $prod)
                            <tr data-product-id="{{ $prod->id }}">
                                <td class="text-center">
                                    <input
                                        type="checkbox"
                                        class="form-check-input product-check-input product-select-checkbox"
                                        value="{{ $prod->id }}"
                                        aria-label="Pilih produk {{ $prod->item }}"
                                    >
                                </td>
                                <td class="text-muted">#{{ $prod->id }}</td>
                                <td class="fw-semibold text-white">{{ $prod->service?->name }} - <span class="text-pink-light">{{ $prod->item }}</span></td>
                                <td data-order="{{ $prod->price }}">
                                    <div class="d-flex flex-column gap-1 small" style="min-width: 170px;">
                                        <div class="d-flex justify-content-between gap-2">
                                            <span class="text-muted">Cost:</span>
                                            <span class="text-light">{{ $prod->cost_price !== null ? rupiah($prod->cost_price) : '-' }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between gap-2">
                                            <span class="text-muted">Sell:</span>
                                            <span class="fw-bold text-white">{{ rupiah($prod->price) }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between gap-2">
                                            <span class="text-muted">Reseller:</span>
                                            <span class="fw-bold text-pink-light">{{ rupiah($prod->effectiveResellerPrice()) }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge rounded-pill" style="background: rgba(255,42,133,0.16); color: #ff7ab8;">{{ $prod->provider?->name }}</span></td>
                                <td class="small text-muted">{{ $prod->created_at }}</td>
                                <td class="small text-muted">{{ $prod->updated_at }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="/adminpanel/products/{{ $prod->id }}/edit" class="btn btn-sm btn-primary">
                                            <i class="fa fa-edit"></i> Edit
                                        </a>
                                        <form method="POST" action="{{ route('adminpanel.products.delete', $prod->id) }}" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus produk ini?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        function filterProductsByService(serviceId) {
            var baseUrl = "{{ route('adminpanel.products') }}";
            window.location.href = serviceId ? (baseUrl + '?service_id=' + encodeURIComponent(serviceId)) : baseUrl;
        }

        $(document).ready(function() {
            // Multi-select DataTable & Bulk Delete
            var $productsTable = $('#productsTable');
            var productsTable = null;
            var selectedProductIds = new Set();

            if ($.fn.DataTable) {
                if ($.fn.DataTable.isDataTable('#productsTable')) {
                    $productsTable.DataTable().destroy();
                }

                productsTable = $productsTable.DataTable({
                    responsive: true,
                    order: [],
                    columnDefs: [
                        { orderable: false, searchable: false, targets: [0, -1] }
                    ]
                });
            }

            function getPageProductCheckboxes() {
                if (productsTable) {
                    return $(productsTable.rows({ page: 'current', search: 'applied' }).nodes()).find('.product-select-checkbox');
                }
                return $productsTable.find('tbody .product-select-checkbox');
            }

            function getAllFilteredProductCheckboxes() {
                if (productsTable) {
                    return $(productsTable.rows({ search: 'applied' }).nodes()).find('.product-select-checkbox');
                }
                return $productsTable.find('tbody .product-select-checkbox');
            }

            function getAllProductCheckboxes() {
                if (productsTable) {
                    return $(productsTable.rows().nodes()).find('.product-select-checkbox');
                }
                return $productsTable.find('tbody .product-select-checkbox');
            }

            function updateProductSelectionUI() {
                var count = selectedProductIds.size;
                $('#selectedProductsCount').text(count);
                $('#btnBulkDeleteProducts').prop('disabled', count === 0);
                $('#btnClearProductSelection').toggleClass('d-none', count === 0);
                $('#productsBulkBar').toggleClass('has-selection', count > 0);

                var $pageBoxes = getPageProductCheckboxes();
                var totalPage = $pageBoxes.length;
                var checkedPage = 0;

                $pageBoxes.each(function() {
                    var id = String($(this).val());
                    var isChecked = selectedProductIds.has(id);
                    $(this).prop('checked', isChecked);
                    $(this).closest('tr').toggleClass('product-row-selected', isChecked);
                    if (isChecked) {
                        checkedPage++;
                    }
                });

                var $selectAll = $('#selectAllProducts');
                if (totalPage === 0 || checkedPage === 0) {
                    $selectAll.prop('checked', false).prop('indeterminate', false);
                } else if (checkedPage === totalPage) {
                    $selectAll.prop('checked', true).prop('indeterminate', false);
                } else {
                    $selectAll.prop('checked', false).prop('indeterminate', true);
                }
            }

            $productsTable.on('change', '.product-select-checkbox', function() {
                var id = String($(this).val());
                if ($(this).is(':checked')) {
                    selectedProductIds.add(id);
                } else {
                    selectedProductIds.delete(id);
                }
                updateProductSelectionUI();
            });

            $('#selectAllProducts').on('change', function() {
                var shouldCheck = $(this).is(':checked');
                getPageProductCheckboxes().each(function() {
                    var id = String($(this).val());
                    if (shouldCheck) {
                        selectedProductIds.add(id);
                    } else {
                        selectedProductIds.delete(id);
                    }
                });
                updateProductSelectionUI();
            });

            $('#btnSelectAllProducts').on('click', function() {
                getAllFilteredProductCheckboxes().each(function() {
                    selectedProductIds.add(String($(this).val()));
                });
                updateProductSelectionUI();
            });

            $('#btnClearProductSelection').on('click', function() {
                selectedProductIds.clear();
                getAllProductCheckboxes().each(function() {
                    $(this).prop('checked', false);
                    $(this).closest('tr').removeClass('product-row-selected');
                });
                updateProductSelectionUI();
            });

            if (productsTable) {
                productsTable.on('draw', function() {
                    updateProductSelectionUI();
                });
            }

            $('#btnBulkDeleteProducts').on('click', function() {
                if (selectedProductIds.size === 0) {
                    return;
                }

                var count = selectedProductIds.size;
                var doSubmit = function() {
                    var $container = $('#bulkProductIdsContainer');
                    $container.empty();
                    selectedProductIds.forEach(function(id) {
                        $container.append(
                            $('<input>', {
                                type: 'hidden',
                                name: 'product_ids[]',
                                value: id
                            })
                        );
                    });
                    $('#bulkDeleteProductsForm').trigger('submit');
                };

                var confirmText = 'Hapus ' + count + ' produk terpilih secara permanen? Tindakan ini tidak dapat dibatalkan.';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Hapus Produk Terpilih?',
                        text: confirmText,
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Hapus',
                        cancelButtonText: 'Batal',
                        background: '#13131d',
                        color: '#fff',
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#3a3a4d'
                    }).then(function(result) {
                        if (result.isConfirmed) {
                            doSubmit();
                        }
                    });
                } else if (window.confirm(confirmText)) {
                    doSubmit();
                }
            });

            updateProductSelectionUI();

            $('#refreshBtn').click(function() {
                let btn = $('#refreshBtn');
                btn.html('<i class="fa fa-spinner fa-spin"></i>');
                let filter_value = $('#category').val();
                let percent = $('#percent').val();
                let service = $('#service_id').val();
                $.ajax({
                    type: 'POST',
                    url: '/api/services/refresh-game',
                    data: {
                        _token: '{{ csrf_token() }}',
                        filter_type: 'game',
                        filter_value: filter_value,
                        service_id: service,
                        percent: percent
                    },
                    beforeSend: function() {
                        btn.attr('disabled', true);
                    },
                    success: function(data) {
                        btn.attr('disabled', false);
                        btn.html('<i class="fa fa-sync"></i> Sync');
                        if (data.success) {
                            $('#msg').removeClass('alert-danger').addClass('alert-success').show();
                            $('#msg').text(data.message);
                            setTimeout(() => {
                                window.location.reload();
                            }, 3000);
                        } else {
                            $('#msg').show();
                            $('#msg').removeClass('alert-success').addClass('alert-danger');
                            $('#msg').text(data.message || 'Gagal refresh product , coba lagi bang');
                        }
                    },
                    error: function(xhr) {
                        btn.attr('disabled', false);
                        btn.html('<i class="fa fa-sync"></i> Sync');
                        let errMsg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'Gagal refresh product , coba lagi bang';
                        $('#msg').show();
                        $('#msg').removeClass('alert-success').addClass('alert-danger');
                        $('#msg').text(errMsg);
                    },
                });
            });
        });
    </script>
@endsection
