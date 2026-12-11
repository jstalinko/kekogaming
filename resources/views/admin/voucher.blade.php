@extends('_lyt.app')

@section('content')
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

    <div class="cyber-step-card">
        <div class="cyber-step-header flex-wrap gap-2">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-ticket"></i></span>
                <div>
                    <h5 class="cyber-step-title">All Vouchers</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Kelola kode promo dan kuota diskon</small>
                </div>
            </div>
            <a href="/adminpanel/voucher/add" class="btn btn-sm btn-primary px-3">
                <i class="fa fa-plus me-1"></i> Add Voucher
            </a>
        </div>
        <div class="card-body p-3 p-md-4 table-responsive">
            <table class="table table-hover align-middle text-white">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Value</th>
                        <th>Quota</th>
                        <th>Used</th>
                        <th>Status</th>
                        <th>Description</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($vouchers as $v)
                        <tr>
                            <td><code class="fw-bold">{{ $v->code }}</code></td>
                            <td>
                                <span class="badge rounded-pill" style="background: rgba(255,42,133,0.16); color: #ff7ab8;">
                                    {{ strtoupper($v->type) }}
                                </span>
                            </td>
                            <td class="fw-bold text-white">
                                {{ $v->type === 'percent' ? ($v->value . '%') : rupiah($v->value) }}
                            </td>
                            <td>{{ $v->quota }}</td>
                            <td>{{ $v->used }}</td>
                            <td>
                                @if ($v->status !== 'active')
                                    <span class="badge rounded-pill bg-secondary px-3">INACTIVE</span>
                                @elseif ((int) $v->used >= (int) $v->quota)
                                    <span class="badge rounded-pill bg-warning text-dark px-3">HABIS</span>
                                @else
                                    <span class="badge rounded-pill bg-success px-3">ACTIVE</span>
                                @endif
                            </td>
                            <td class="text-muted small">{{ $v->description }}</td>
                            <td class="small text-muted">{{ $v->created_at }}</td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="/adminpanel/voucher/{{ $v->id }}/edit" class="btn btn-sm btn-primary">Edit</a>
                                    <form method="POST" action="{{ route('adminpanel.voucher.delete', $v->id) }}" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus voucher ini?')">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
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
