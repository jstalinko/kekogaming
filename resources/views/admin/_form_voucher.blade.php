@extends('_lyt.app')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger rounded-3 border-0 mb-3" style="background: rgba(220, 53, 69, 0.2); color: #ea868f;">
            <i class="fa-solid fa-circle-exclamation me-2"></i>{{ $errors->first() }}
        </div>
    @endif

    <div class="cyber-step-card">
        <div class="cyber-step-header">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-ticket"></i></span>
                <h5 class="cyber-step-title mb-0">{{ $isEdit ? 'Edit Voucher Promo' : 'Add Voucher Promo' }}</h5>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <form @if ($isEdit) action="/adminpanel/voucher/{{ $edit->id }}/edit" @else action="/adminpanel/voucher/add" @endif method="post">
                @csrf
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="code" class="form-label small fw-semibold text-light">Kode Voucher <span class="text-muted">(Opsional, otomatis jika kosong)</span></label>
                        <input type="text" name="code" id="code" class="form-control text-uppercase"
                            value="{{ old('code', $isEdit ? $edit->code : '') }}"
                            placeholder="Contoh: HEMAT10 atau biarkan kosong untuk auto-generate">
                    </div>
                    <div class="col-md-6">
                        <label for="status" class="form-label small fw-semibold text-light">Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="active" @selected(old('status', $isEdit ? $edit->status : 'active') === 'active')>Active</option>
                            <option value="inactive" @selected(old('status', $isEdit ? $edit->status : 'active') === 'inactive')>Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="type" class="form-label small fw-semibold text-light">Voucher Type</label>
                        <select name="type" id="type" class="form-select">
                            <option value="nominal" @selected(old('type', $isEdit ? $edit->type : 'nominal') === 'nominal')>Nominal (IDR)</option>
                            <option value="percent" @selected(old('type', $isEdit ? $edit->type : 'nominal') === 'percent')>Percent (%)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="value" class="form-label small fw-semibold text-light">Discount Value</label>
                        <div class="input-group">
                            <input type="number" min="1" name="value" value="{{ old('value', $isEdit ? $edit->value : '') }}" id="value" class="form-control" required>
                            <div class="input-group-text" id="disc_detail">IDR</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="quota" class="form-label small fw-semibold text-light">Quota (Max Use)</label>
                        <input type="number" min="1" name="quota" id="quota" value="{{ old('quota', $isEdit ? $edit->quota : '') }}" class="form-control" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="desc" class="form-label small fw-semibold text-light">Description</label>
                    <textarea name="desc" id="desc" rows="3" class="form-control">{{ old('desc', $isEdit ? $edit->description : '') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary px-4 py-2">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Voucher
                </button>
            </form>
        </div>
    </div>
@endsection

@section('js')
    <script>
        $(document).ready(function() {
            $('#code').on('input', function() {
                $(this).val($(this).val().toUpperCase().replace(/[^A-Z0-9_-]/g, ''));
            });

            $('#type').change(function() {
                if ($(this).val() == 'nominal') {
                    $('#disc_detail').html('IDR');
                    $('#value').removeAttr('max');
                } else {
                    $('#disc_detail').html('%');
                    $('#value').attr('max', 99);
                }
            }).trigger('change');
        });
    </script>
@endsection
