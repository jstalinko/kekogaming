@extends('layouts.app')

@section('content')
    <div class="container" id="game">
        <div class="cyber-step-card">
            <div class="cyber-step-header flex-wrap gap-3">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa-solid fa-tags"></i></span>
                    <div>
                        <h5 class="cyber-step-title">Daftar Harga Layanan</h5>
                        <small class="text-muted" style="font-size: 0.78rem;">Pilih kategori produk untuk memfilter daftar harga reguler & reseller</small>
                    </div>
                </div>
                <div style="min-width: 240px;">
                    <select class="form-select form-select-sm" onchange="filterCat()" id="kategori" aria-label="Pilih Kategori">
                        <option value="" selected>Semua Kategori Game / Layanan</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}" {{ request('cat') == $service->id ? 'selected' : '' }}>
                                {{ $service->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle text-white">
                        <thead class="table-light">
                            <tr>
                                <th>Item / Nominal</th>
                                <th>Produk / Game</th>
                                <th>Harga Member</th>
                                <th>Harga Reseller</th>
                                <th>Status</th>
                                <th>Aksi</th>
                                <th>Update Terakhir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                <tr>
                                    <td class="fw-semibold text-white">{{ $product->item }}</td>
                                    <td class="text-muted">{{ $product->service?->name ?? '-' }}</td>
                                    <td class="fw-bold text-white">{{ rupiah($product->price) }}</td>
                                    <td class="fw-bold text-pink-light">{{ rupiah($product->effectiveResellerPrice()) }}</td>
                                    <td>
                                        <span class="badge rounded-pill bg-primary px-3 py-1">Aktif</span>
                                    </td>
                                    <td>
                                        @if ($product->service?->slug)
                                            <button class="btn btn-sm btn-primary px-3"
                                                onclick="window.location.href='/order/{{ $product->service->slug }}'">
                                                <i class="fa-solid fa-cart-shopping me-1"></i> Beli
                                            </button>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ $product->updated_at?->diffForHumans() ?? $product->created_at?->diffForHumans() ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script type="text/javascript">
        function filterCat() {
            var kategori = document.getElementById('kategori').value;
            window.location.href = '/daftar-harga/?cat=' + kategori;
        }
    </script>
@endsection
