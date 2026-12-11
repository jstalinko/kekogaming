@extends('_lyt.app')

@section('content')
    @if (session('success'))
        <div class="alert alert-success rounded-3 border-0 mb-3" style="background: rgba(25, 135, 84, 0.2); color: #75b798;">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
        </div>
    @endif

    <div class="cyber-step-card">
        <div class="cyber-step-header flex-wrap gap-2">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-gamepad"></i></span>
                <div>
                    <h5 class="cyber-step-title">All Services</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Daftar kategori game & layanan digital yang aktif</small>
                </div>
            </div>
            <a href="{{ route('adminpanel.services.add') }}" class="btn btn-sm btn-primary px-3">
                <i class="fa fa-plus me-1"></i> Add Service
            </a>
        </div>
        <div class="card-body p-3 p-md-4 table-responsive">
            <table class="table table-hover align-middle text-white">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Service Info</th>
                        <th>Category</th>
                        <th>Required Form Fields</th>
                        <th>Referral Commission</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($services as $ser)
                        <tr>
                            <td class="text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="{{ $ser->image }}" class="rounded-3"
                                        style="width: 56px; height: 56px; object-fit: cover; border: 1px solid rgba(255,42,133,0.35);"
                                        alt="{{ $ser->name }}">
                                    <div>
                                        <h6 class="fw-bold text-white mb-0">{{ $ser->name }}</h6>
                                        <small class="text-muted">{{ $ser->slug }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge rounded-pill" style="background: rgba(255,42,133,0.16); color: #ff7ab8;">
                                    {{ strtoupper($ser->category) }}
                                </span>
                            </td>
                            <td class="small text-light">
                                @php
                                    $decodedFields = json_decode($ser->form_fields, true);
                                    $fieldsText = is_array($decodedFields)
                                        ? collect($decodedFields)->flatten()->filter(fn ($v) => $v !== null && $v !== '')->implode(', ')
                                        : (string) ($ser->form_fields ?? '');
                                    $isLongFields = \Illuminate\Support\Str::length($fieldsText) > 45;
                                @endphp
                                <div class="form-fields-cell" style="max-width: 260px; white-space: normal; overflow-wrap: anywhere; word-break: break-word;">
                                    @if ($isLongFields)
                                        <code class="d-inline-block text-break" style="white-space: normal; overflow-wrap: anywhere; word-break: break-word; max-width: 100%;">
                                            <span class="fields-short">{{ \Illuminate\Support\Str::limit($fieldsText, 45) }}</span>
                                            <span class="fields-full d-none">{{ $fieldsText }}</span>
                                        </code>
                                        <button type="button"
                                            class="btn btn-link btn-sm p-0 ms-1 text-pink-light text-decoration-none fw-semibold"
                                            style="font-size: 0.74rem;"
                                            aria-expanded="false"
                                            onclick="toggleFormFields(this)">
                                            View more
                                        </button>
                                    @else
                                        <code class="d-inline-block text-break" style="white-space: normal; overflow-wrap: anywhere; word-break: break-word; max-width: 100%;">{{ $fieldsText }}</code>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="badge rounded-pill" style="background: rgba(25, 135, 84, 0.18); color: #75b798;">
                                    {{ $ser->referralCommissionLabel() }}
                                    ({{ $ser->referral_commission_type === 'fixed' ? 'Fixed' : 'Persen' }})
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input service-active-switch"
                                            type="checkbox"
                                            role="switch"
                                            id="serviceSwitch{{ $ser->id }}"
                                            data-url="{{ route('adminpanel.services.toggle', $ser->id) }}"
                                            {{ $ser->active ? 'checked' : '' }}
                                            onchange="toggleServiceActive(this)">
                                    </div>
                                    <span class="badge rounded-pill service-status-badge {{ $ser->active ? 'bg-success' : 'bg-secondary' }}"
                                        style="font-size: 0.72rem;">
                                        {{ $ser->active ? 'ON' : 'OFF' }}
                                    </span>
                                </div>
                            </td>
                            <td class="small text-muted">{{ $ser->created_at }}</td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="/adminpanel/services/{{ $ser->id }}/edit" class="btn btn-sm btn-primary">
                                        <i class="fa fa-edit"></i>
                                    </a>
                                    <form method="POST" action="{{ route('adminpanel.services.delete', $ser->id) }}" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus layanan ini?')">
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
@endsection

@section('js')
    <script>
        function toggleFormFields(btn) {
            var cell = btn.closest('.form-fields-cell');
            if (!cell) return;
            var shortEl = cell.querySelector('.fields-short');
            var fullEl = cell.querySelector('.fields-full');
            if (!shortEl || !fullEl) return;

            var isExpanded = !fullEl.classList.contains('d-none');
            if (isExpanded) {
                fullEl.classList.add('d-none');
                shortEl.classList.remove('d-none');
                btn.setAttribute('aria-expanded', 'false');
                btn.textContent = 'View more';
            } else {
                shortEl.classList.add('d-none');
                fullEl.classList.remove('d-none');
                btn.setAttribute('aria-expanded', 'true');
                btn.textContent = 'View less';
            }
        }

        function toggleServiceActive(input) {
            var url = input.getAttribute('data-url');
            var desired = input.checked;
            var wrapper = input.closest('td');
            var badge = wrapper ? wrapper.querySelector('.service-status-badge') : null;

            input.disabled = true;

            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ active: desired ? 1 : 0 })
            })
            .then(function(res) {
                if (!res.ok) throw new Error('Request failed');
                return res.json();
            })
            .then(function(data) {
                var isActive = !!data.active;
                input.checked = isActive;
                if (badge) {
                    badge.textContent = isActive ? 'ON' : 'OFF';
                    badge.classList.toggle('bg-success', isActive);
                    badge.classList.toggle('bg-secondary', !isActive);
                }
            })
            .catch(function() {
                input.checked = !desired;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: 'Tidak dapat mengubah status layanan.',
                        background: '#13131d',
                        color: '#fff',
                        confirmButtonColor: '#ff2a85'
                    });
                }
            })
            .finally(function() {
                input.disabled = false;
            });
        }
    </script>
@endsection
