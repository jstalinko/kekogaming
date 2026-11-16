@extends('_lyt.app')

@section('content')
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
                    <div class="col-md-4">
                        <label for="type" class="form-label small fw-semibold text-light">Voucher Type</label>
                        <select name="type" id="type" class="form-select">
                            <option value="nominal" @if ($isEdit && $edit->type == 'nominal') selected @endif>Nominal (IDR)</option>
                            <option value="percent" @if ($isEdit && $edit->type == 'percent') selected @endif>Percent (%)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="value" class="form-label small fw-semibold text-light">Discount Value</label>
                        <div class="input-group">
                            <input type="number" name="value" @if ($isEdit) value="{{ $edit->value }}" @endif id="value" class="form-control">
                            <div class="input-group-text" id="disc_detail">IDR</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="quota" class="form-label small fw-semibold text-light">Quota (Max Use)</label>
                        <input type="number" name="quota" id="quota" @if ($isEdit) value="{{ $edit->quota }}" @endif class="form-control">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="desc" class="form-label small fw-semibold text-light">Description</label>
                    <textarea name="desc" id="desc" rows="3" class="form-control">@if ($isEdit){{ $edit->description }}@endif</textarea>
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
            $('#type').change(function() {
                if ($(this).val() == 'nominal') {
                    $('#disc_detail').html('IDR');
                } else {
                    $('#disc_detail').html('%');
                }
            }).trigger('change');
        });
    </script>
@endsection
