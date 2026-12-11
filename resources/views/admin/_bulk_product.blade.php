@extends('_lyt.app')

@section('content')
    @if (session('success'))
        <div class="alert alert-success rounded-3 border-0 mb-3" style="background: rgba(25, 135, 84, 0.2); color: #75b798;">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger rounded-3 border-0 mb-3" style="background: rgba(220, 53, 69, 0.2); color: #ff8592;">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
        </div>
    @endif

    <div class="cyber-step-card">
        <div class="cyber-step-header flex-wrap gap-2">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-file-import"></i></span>
                <div>
                    <h5 class="cyber-step-title">Add Bulk Product</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Import file Excel (.xlsx) / CSV dari Get API Product atau masukkan data CSV manual per baris</small>
                </div>
            </div>
            <a href="{{ route('adminpanel.products.addapi') }}" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                <i class="fa-solid fa-bolt text-pink me-1"></i> Get API Product
            </a>
        </div>
        <div class="card-body p-3 p-md-4">
            <form action="/adminpanel/products/bulk" method="post" enctype="multipart/form-data">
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

                <div class="p-3 rounded-3 mb-4" style="background: rgba(255, 42, 133, 0.06); border: 1px dashed rgba(255, 42, 133, 0.35);">
                    <label for="import_file" class="form-label small fw-semibold text-light">
                        <i class="fa-solid fa-file-excel text-success me-1"></i> Import File Excel (.xlsx) / CSV (Opsional)
                    </label>
                    <input type="file" name="import_file" id="import_file" class="form-control mb-2" accept=".xlsx,.csv,.txt">
                    <small class="text-muted d-block mb-2">
                        Mendukung file hasil export dari <strong>Get API Product</strong> dengan kolom
                        <code>product_code, product_name, product_item, cost_price, price, reseller_price, status</code>
                        atau format 4 kolom <code>provider_item, name, item, price</code>.
                    </small>
                    <div class="form-check">
                        <input type="hidden" name="only_available" value="0">
                        <input class="form-check-input" type="checkbox" name="only_available" id="only_available" value="1" checked>
                        <label class="form-check-label small text-light" for="only_available">
                            Hanya import produk berstatus <code>available</code> (lewati status <code>empty</code>)
                        </label>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-1">
                        <label for="bulk" class="form-label small fw-semibold text-light mb-0">Bulk Data Manual (jika tidak upload file)</label>
                        <code>Format: provider_item,name,item,price | Ex: 313,diamond,86 diamond,19000</code>
                    </div>
                    <textarea name="bulk" id="bulk" cols="30" rows="10" class="form-control" placeholder="313,diamond,86 diamond,19000"></textarea>
                </div>
                <button type="submit" class="btn btn-primary px-4 py-2">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Product
                </button>
            </form>
        </div>
    </div>
@endsection
