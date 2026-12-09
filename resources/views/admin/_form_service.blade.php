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
                <span class="cyber-step-number"><i class="fa-solid fa-gamepad"></i></span>
                <h5 class="cyber-step-title mb-0">{{ $isEdit ? 'Edit Service' : 'Add Service' }}</h5>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <form @if ($isEdit) action="/adminpanel/services/{{ $edit->id }}/edit" @else action="/adminpanel/services/add" @endif
                method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label small fw-semibold text-light">Service Name</label>
                        <input type="text" name="name" id="name" placeholder="Mobile Legends" class="form-control"
                            @if ($isEdit) value="{{ $edit->name }}" @endif>
                    </div>
                    <div class="col-md-6">
                        <label for="category" class="form-label small fw-semibold text-light">Category</label>
                        @php $cat = array_keys(\App\Models\Services::CATEGORIES); @endphp
                        <select name="category" id="category" class="form-select">
                            @foreach ($cat as $c)
                                <option value="{{ $c }}" @if ($isEdit && $edit->category == $c) selected @endif>
                                    {{ ucfirst($c) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label small fw-semibold text-light">Description</label>
                    <textarea name="description" id="description" rows="4" placeholder="Jual Diamond Mobile Legends" class="form-control">@if ($isEdit){!! $edit->description !!}@endif</textarea>
                </div>

                <div class="row g-3 align-items-center mb-3">
                    <div class="col-md-6">
                        <label for="image" class="form-label small fw-semibold text-light">Cover Image</label>
                        <input type="file" name="image" accept="image/*" id="image" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <img @if ($isEdit) src="{{ $edit->image }}" @else style="display: none" @endif
                            alt="Preview Image" class="img-fluid rounded-3" style="max-height: 110px; border: 1px solid rgba(255,42,133,0.4);" id="imgPreview">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="required_form" class="form-label small fw-semibold text-light">Required Form Inputs</label>
                    <select name="required_form" id="required_form" class="form-select">
                        @for ($i = 1; $i <= 8; $i++)
                            <option value="{{ $i }}" @if ($isEdit && $edit->required_form == $i) selected @endif>
                                {{ $i }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold text-light d-block mb-1">Form Fields</label>
                    <small class="text-pink-light d-block mb-2">
                        * Gunakan format ini jika membuat select option: <code>label|name:value,name:value</code>
                    </small>
                    <div id="form_fields" class="row g-2">
                        @if ($isEdit)
                            @foreach (json_decode($edit->form_fields) as $item)
                                <div class="col-md-6">
                                    <input type="text" name="form_fields[]" placeholder="Label Name" class="form-control" value="{{ $item }}">
                                </div>
                            @endforeach
                        @else
                            <div class="col-md-6">
                                <input type="text" name="form_fields[]" placeholder="Label name" value="User ID" class="form-control">
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold text-light d-block mb-1">Komisi Referral</label>
                    <div class="row g-3">
                        @php
                            $refType = $isEdit ? ($edit->referral_commission_type ?? 'percentage') : 'percentage';
                            $refVal = $isEdit && $edit->referral_commission_value !== null
                                ? $edit->referral_commission_value
                                : ($refType === 'fixed' ? 200 : 0.3);
                        @endphp
                        <div class="col-md-6">
                            <label for="referral_commission_type" class="form-label small text-muted mb-1">Tipe Komisi</label>
                            <select name="referral_commission_type" id="referral_commission_type" class="form-select">
                                <option value="percentage" {{ $refType === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                                <option value="fixed" {{ $refType === 'fixed' ? 'selected' : '' }}>Fixed (IDR)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="referral_commission_value" class="form-label small text-muted mb-1">Nilai Komisi</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" name="referral_commission_value" id="referral_commission_value"
                                    class="form-control" value="{{ $refVal }}">
                                <span class="input-group-text" id="referral_commission_unit">{{ $refType === 'fixed' ? 'IDR' : '%' }}</span>
                            </div>
                            <small class="text-muted">Default: 0.3% (Percentage) atau Rp 200 (Fixed).</small>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold text-light d-block mb-1">Status Layanan</label>
                    <input type="hidden" name="active" value="0">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="serviceActiveSwitch"
                            name="active" value="1"
                            @if (!$isEdit || $edit->active) checked @endif>
                        <label class="form-check-label small text-light" for="serviceActiveSwitch">
                            Aktifkan layanan di halaman depan
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary px-4 py-2">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Service
                </button>
            </form>
        </div>
    </div>
@endsection

@section('js')
    <script>
        $(document).ready(function() {
            $('#required_form').change(function() {
                var val = $(this).val();
                var html = '';
                for (var i = 0; i < val; i++) {
                    html += '<div class="col-md-6"><input type="text" name="form_fields[]" placeholder="Label Name" class="form-control"></div>';
                }
                $('#form_fields').html(html);
            });

            $('#image').change(function() {
                var file = $(this)[0].files[0];
                var reader = new FileReader();
                reader.onload = function(e) {
                    $('#imgPreview').attr('src', e.target.result);
                    $('#imgPreview').show();
                }
                reader.readAsDataURL(file);
            });

            $('#referral_commission_type').change(function() {
                var type = $(this).val();
                var valInput = $('#referral_commission_value');
                var currentVal = parseFloat(valInput.val());
                if (type === 'fixed') {
                    $('#referral_commission_unit').text('IDR');
                    if (isNaN(currentVal) || currentVal === 0.3) {
                        valInput.val('200');
                    }
                } else {
                    $('#referral_commission_unit').text('%');
                    if (isNaN(currentVal) || currentVal === 200) {
                        valInput.val('0.3');
                    }
                }
            });
        });
    </script>
@endsection
