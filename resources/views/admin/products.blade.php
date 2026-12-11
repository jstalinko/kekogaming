@extends('_lyt.app')

@section('content')
    @if (session('success'))
        <div class="alert alert-success rounded-3 border-0 mb-3" style="background: rgba(25, 135, 84, 0.2); color: #75b798;">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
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
        <div class="card-body p-3 p-md-4 table-responsive">
            <table class="table table-hover align-middle text-white">
                <thead class="table-light">
                    <tr>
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
                        <tr>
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
                                    <a href="/adminpanel/products/{{ $prod->id }}/delete" class="btn btn-sm btn-outline-danger">
                                        <i class="fa fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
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
            $('#refreshBtn').click(function() {
                let btn = $('#refreshBtn');
                btn.html('<i class="fa fa-spinner fa-spin"></i>');
                let filter_value = $('#category').val();
                let percent = $('#percent').val();
                let service = $('#service_id').val();
                $.ajax({
                    type: 'GET',
                    url: '/api/services/refresh-game?filter_type=game&filter_value=' +
                        filter_value + '&service_id=' + service + '&percent=' + percent,
                    beforeSend: function() {
                        btn.attr('disabled', true);
                    },
                    success: function(data) {
                        btn.attr('disabled', false);
                        btn.html('<i class="fa fa-sync"></i> Sync');
                        if (data.success) {
                            $('#msg').show();
                            $('#msg').html(data.message);
                            setTimeout(() => {
                                window.location.reload();
                            }, 3000);
                        } else {
                            $('#msg').show();
                            $('#msg').removeClass('alert-success').addClass('alert-danger');
                            $('#msg').html('Gagal refresh product , coba lagi bang');
                        }
                    },
                });
            });
        });
    </script>
@endsection
