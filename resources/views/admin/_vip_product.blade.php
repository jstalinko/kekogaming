@extends('_lyt.app')

@section('content')
    <div class="cyber-step-card">
        <div class="cyber-step-header">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-bolt"></i></span>
                <div>
                    <h5 class="cyber-step-title">Auto Add Product (VIP-API)</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Tarik daftar layanan dari API provider dan sesuaikan persentase margin harga</small>
                </div>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="kategori" class="form-label small fw-semibold text-light">Kategori</label>
                    <select name="kategori" id="kategori" class="form-select">
                        <option value="game-streaming">Game & Streaming</option>
                        <option value="postpaid">Postpaid</option>
                        <option value="prepaid">Prepaid</option>
                        <option value="sosmed">Social Media</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filter_type" class="form-label small fw-semibold text-light">Filter Type</label>
                    <select name="filter_type" id="filter_type" class="form-select">
                        <option value="brand">BRAND</option>
                        <option value="type">TYPE</option>
                        <option value="game">GAME</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filter_value" class="form-label small fw-semibold text-light">Filter Value</label>
                    <input type="text" name="filter_value" id="filter_value" class="form-control" placeholder="voucher-game">
                </div>
            </div>

            <div class="row g-3 align-items-end mb-4">
                <div class="col-md-8">
                    <label for="harga" class="form-label small fw-semibold text-light">Markup Harga (%)</label>
                    <div class="input-group">
                        <input type="number" name="harga" id="harga" class="form-control" placeholder="Masukkan persentase markup harga">
                        <span class="input-group-text">+%</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <input type="button" class="btn btn-primary w-100 py-2" onclick="getProductApi(this)" value="Get Product from API">
                </div>
            </div>

            <form action="/adminpanel/products/bulk" id="result" style="display:none" method="post" class="pt-3 border-top" style="border-color: rgba(255,255,255,0.08) !important;">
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
                    <label for="bulk" class="form-label small fw-semibold text-light">Generated Bulk Data</label>
                    <textarea name="bulk" id="bulk" cols="30" rows="10" class="form-control"></textarea>
                </div>
                <input type="submit" class="btn btn-primary px-4 py-2" value="Save Product">
            </form>
        </div>
    </div>
@endsection

@section('js')
    <script>
        function getProductApi(id) {
            var filter_type = $('#filter_type').val();
            var filter_value = $('#filter_value').val();
            var kategori = $('#kategori').val();
            var btn = $(id);
            if (kategori != '') {
                $.ajax({
                    url: '/api/services/' + kategori + '?filter_type=' + filter_type + '&filter_value=' + filter_value,
                    type: 'GET',
                    beforeSend: function() {
                        btn.attr('disabled', true);
                        btn.val('Loading...');
                    },
                    success: function(data) {
                        btn.attr('disabled', false);
                        btn.val('Get Product from API');
                        if (data.result) {
                            $('#result').show();
                            var dd = '';
                            var ddd = data.data;
                            ddd.forEach((v, i) => {
                                var harga = $('#harga').val();
                                var harga_fix = v.price.special;
                                if (v.status == 'empty') return;
                                var code = (v.code == undefined) ? v.id : v.code;
                                var brand = (v.brand == undefined) ? (v.game ? v.game : v.type) : v.brand;
                                if (harga != '') {
                                    harga_fix = parseInt(v.price.special) + (parseInt(v.price.special) * parseInt(harga) / 100);
                                    harga_fix = Math.round(harga_fix);
                                }
                                dd += code + ',' + brand + ',' + v.name + ',' + harga_fix + '\n';
                            });
                            $('#bulk').val(dd);
                        } else {
                            alert('Error : ' + data.message);
                        }
                    },
                    error: function(data) {
                        alert('Error : ' + data);
                    }
                });
            } else {
                alert('isi kategori dulu bro');
                return;
            }
        }
    </script>
@endsection
