@extends('_lyt.app')

@section('content')
    <link rel="stylesheet" href="{{ asset('assets/frontend/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/frontend/custom.css') }}">
    <style>
        .page-wrapper {
            background-color: #08080c !important;
            background-image: radial-gradient(circle at 20% 10%, rgba(255, 42, 133, 0.08) 0%, transparent 40%);
            color: #f4f4f8 !important;
            min-height: 100vh;
        }
    </style>

    <div class="container py-3">
        <div class="cyber-step-card">
            <div class="cyber-step-header">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa fa-exchange-alt"></i></span>
                    <div>
                        <h5 class="cyber-step-title">Riwayat Mutasi Saldo</h5>
                        <small class="text-muted" style="font-size: 0.78rem;">Catatan aliran saldo masuk dan keluar pada akun Anda</small>
                    </div>
                </div>
            </div>
            <div class="card-body p-3 p-md-4 table-responsive">
                <table class="table table-hover align-middle text-white">
                    <thead class="table-light">
                        <tr>
                            <th>Tipe</th>
                            <th>Nominal</th>
                            <th>Keterangan</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($mutasi as $emot)
                            <tr>
                                <td>
                                    @if ($emot->type == 'in')
                                        <span class="badge rounded-pill bg-success px-3">+ Masuk</span>
                                    @else
                                        <span class="badge rounded-pill bg-danger px-3">- Keluar</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($emot->type == 'in')
                                        <span class="fw-bold text-success">+ {{ rupiah($emot->amount) }}</span>
                                    @else
                                        <span class="fw-bold text-pink-light">- {{ rupiah($emot->amount) }}</span>
                                    @endif
                                </td>
                                <td class="text-white">
                                    {{ $emot->description }}
                                    @if ($emot->admin_note)
                                        <small class="d-block text-muted">Catatan admin: {{ $emot->admin_note }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if ($emot->status === \App\Models\Mutasi::STATUS_SUCCESS)
                                        <span class="badge rounded-pill bg-success px-3">SUCCESS</span>
                                    @elseif ($emot->status === \App\Models\Mutasi::STATUS_FAILED)
                                        <span class="badge rounded-pill bg-danger px-3">REJECTED</span>
                                    @else
                                        <span class="badge rounded-pill bg-warning text-dark px-3">PENDING</span>
                                    @endif
                                </td>
                                <td class="small text-muted">{{ $emot->created_at }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
