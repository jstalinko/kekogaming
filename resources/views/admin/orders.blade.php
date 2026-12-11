@extends('_lyt.app')

@section('content')
    <div class="cyber-step-card">
        <div class="cyber-step-header">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-bag-shopping"></i></span>
                <div>
                    <h5 class="cyber-step-title">All Orders Management</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Kelola status pembayaran dan status pengiriman semua transaksi</small>
                </div>
            </div>
        </div>
        <div class="card-body p-3 p-md-4 table-responsive">
            <table class="table table-hover align-middle text-white">
                <thead class="table-light">
                    <tr>
                        <th>Reference</th>
                        <th>Invoice</th>
                        <th>Services</th>
                        <th>Data</th>
                        <th>Price</th>
                        <th>Payment Status</th>
                        <th>Order Status</th>
                        <th>Detail</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $or)
                        <!-- Detail Modal -->
                        <div class="modal fade" id="detail_{{ $or->id }}" tabindex="-1" aria-labelledby="detail_{{ $or->id }}" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold font-cyber text-white" id="detail_{{ $or->id }}">
                                            <i class="fa-solid fa-receipt text-pink me-2"></i>INVOICE #{{ $or->invoice }}
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-4">
                                        <div class="row g-3 mb-3">
                                            <div class="col-6">
                                                <small class="text-muted d-block">Reference</small>
                                                <span class="fw-bold text-white">{{ $or->reference }}</span>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted d-block">Invoice</small>
                                                <span class="fw-bold text-pink-light font-cyber">#{{ $or->invoice }}</span>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted d-block">Services</small>
                                                <span class="fw-semibold text-white">{{ $or->product?->service?->name }} - {{ $or->product?->item }}</span>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted d-block">Price</small>
                                                <span class="fw-bold text-pink-light">{{ $or->product?->price }}</span>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted d-block">Payment Status</small>
                                                <span class="badge bg-primary">{{ $or->status }}</span>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted d-block">Order Status</small>
                                                <span class="badge bg-secondary">{{ $or->order_status }}</span>
                                            </div>
                                            @if (!empty($or->promo_code))
                                                <div class="col-6">
                                                    <small class="text-muted d-block">Voucher Promo</small>
                                                    <span class="fw-bold" style="color: #75b798;">{{ $or->promo_code }} (-{{ rupiah((int) ($or->discount_amount ?? 0)) }})</span>
                                                </div>
                                            @endif
                                            @if (!empty($or->referral_code))
                                                <div class="col-6">
                                                    <small class="text-muted d-block">Referral Code</small>
                                                    <span class="fw-bold text-pink-light">{{ $or->referral_code }}</span>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="mb-3">
                                            <small class="text-muted d-block mb-1">Data Tujuan</small>
                                            <pre>{{ $or->data }}</pre>
                                        </div>
                                        <div class="mb-3">
                                            <small class="text-muted d-block mb-1">Detail Response</small>
                                            <pre>{{ $or->detail }}</pre>
                                        </div>
                                        <div>
                                            <small class="text-muted d-block">Tanggal Transaksi</small>
                                            <span class="small text-white">{{ $or->created_at }}</span>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-danger btn-sm px-4" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <tr>
                            <td class="small text-muted">{{ $or->reference }}</td>
                            <td class="fw-bold font-cyber text-pink-light">#{{ $or->invoice }}</td>
                            <td class="fw-semibold text-white">{{ $or->product?->service?->name }} - {{ $or->product?->item }}</td>
                            <td><pre>{{ $or->data }}</pre></td>
                            <td class="fw-bold text-white">{{ $or->product?->price }}</td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-{{ statusClass($or->status) }} dropdown-toggle rounded-pill px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        {{ $or->status }}
                                    </button>
                                    <ul class="dropdown-menu">
                                        @foreach (['pending' => 'Pending', 'cancelled' => 'Cancel', 'completed' => 'Complete', 'processing' => 'Process'] as $statusValue => $statusLabel)
                                            <li>
                                                <form method="POST" action="{{ route('adminpanel.orders.status') }}">
                                                    @csrf
                                                    <input type="hidden" name="id" value="{{ $or->id }}">
                                                    <input type="hidden" name="type" value="payment">
                                                    <input type="hidden" name="s" value="{{ $statusValue }}">
                                                    <button type="submit" class="dropdown-item">{{ $statusLabel }}</button>
                                                </form>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-{{ statusClass($or->order_status) }} dropdown-toggle rounded-pill px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        {{ $or->order_status }}
                                    </button>
                                    <ul class="dropdown-menu">
                                        @foreach (['pending' => 'Pending', 'cancelled' => 'Cancel', 'completed' => 'Complete', 'processing' => 'Process'] as $statusValue => $statusLabel)
                                            <li>
                                                <form method="POST" action="{{ route('adminpanel.orders.status') }}">
                                                    @csrf
                                                    <input type="hidden" name="id" value="{{ $or->id }}">
                                                    <input type="hidden" name="type" value="order">
                                                    <input type="hidden" name="s" value="{{ $statusValue }}">
                                                    <button type="submit" class="dropdown-item">{{ $statusLabel }}</button>
                                                </form>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </td>
                            <td>
                                <a href="#" data-bs-toggle="modal" data-bs-target="#detail_{{ $or->id }}" class="btn btn-sm btn-primary">
                                    <i class="fa fa-info-circle"></i>
                                </a>
                            </td>
                            <td class="small text-muted">{{ $or->created_at }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
