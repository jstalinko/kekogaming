@extends('_lyt.app')

@section('content')
    @if (session('success'))
        <div class="alert alert-success rounded-3 border-0 mb-3" style="background: rgba(25, 135, 84, 0.2); color: #75b798;">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
        </div>
    @endif

    <div class="cyber-step-card">
        <div class="cyber-step-header">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-gem"></i></span>
                <h5 class="cyber-step-title mb-0">{{ $isEdit ? 'Edit Product' : 'Add Product' }}</h5>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <form @if ($isEdit) action="/adminpanel/products/{{ $edit->id }}/edit" @else action="/adminpanel/products/add" @endif method="post">
                @csrf
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="service_id" class="form-label small fw-semibold text-light">Service</label>
                        <select name="service_id" id="service_id" class="form-select">
                            @foreach (\App\Models\Services::all() as $service)
                                <option value="{{ $service->id }}" @if ($isEdit && $edit->service_id == $service->id) selected @endif>
                                    {{ strtoupper($service->category) }} - {{ $service->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="provider_id" class="form-label small fw-semibold text-light">Provider</label>
                        <select name="provider_id" id="provider_id" class="form-select">
                            @foreach (\App\Models\Providers::all() as $provider)
                                <option value="{{ $provider->id }}" @if ($isEdit && $edit->provider_id == $provider->id) selected @endif>
                                    {{ $provider->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="provider_item" class="form-label small fw-semibold text-light">Provider ID / Code</label>
                        <input type="text" name="provider_item" id="provider_item"
                            @if ($isEdit) value="{{ $edit->provider_item }}" @endif
                            placeholder="Product ID di provider" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label for="name" class="form-label small fw-semibold text-light">Name / Sub-label</label>
                        <input type="text" name="name" id="name" placeholder="Diamond" class="form-control"
                            @if ($isEdit) value="{{ $edit->name }}" @endif>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-12">
                        <label for="item" class="form-label small fw-semibold text-light">Item Name</label>
                        <input type="text" name="item" id="item" placeholder="86 Diamond" class="form-control"
                            @if ($isEdit) value="{{ $edit->item }}" @endif>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label for="cost_price" class="form-label small fw-semibold text-light">Cost Price (IDR)</label>
                        <input type="number" name="cost_price" id="cost_price" placeholder="Opsional, misal: 17500" class="form-control"
                            @if ($isEdit) value="{{ $edit->cost_price }}" @endif>
                    </div>
                    <div class="col-md-4">
                        <label for="price" class="form-label small fw-semibold text-light">Sell Price (IDR)</label>
                        <input type="number" name="price" id="price" placeholder="19000" class="form-control"
                            @if ($isEdit) value="{{ $edit->price }}" @endif>
                    </div>
                    <div class="col-md-4">
                        <label for="reseller_price" class="form-label small fw-semibold text-light">Reseller Price (IDR)</label>
                        <input type="number" name="reseller_price" id="reseller_price" placeholder="Kosong = Sell Price - 5%" class="form-control"
                            @if ($isEdit) value="{{ $edit->reseller_price }}" @endif>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary px-4 py-2">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Product
                </button>
            </form>
        </div>
    </div>
@endsection
