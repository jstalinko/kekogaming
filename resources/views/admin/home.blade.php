@extends('_lyt.app')

@section('content')
    <!-- Cyber KPI Stat Cards -->
    <div class="row g-3 justify-content-center mb-4">
        <div class="col-lg-4 col-md-6">
            <div class="white-box analytics-info h-100" style="border-left: 4px solid #ff2a85 !important;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="box-title text-uppercase small text-muted mb-0" style="letter-spacing: 0.8px;">Completed Orders</h6>
                    <span class="badge rounded-pill" style="background: rgba(255,42,133,0.16); color: #ff7ab8;">
                        <i class="fa-solid fa-check-double"></i>
                    </span>
                </div>
                <ul class="list-inline two-part d-flex align-items-center mb-0">
                    <li>
                        <div id="sparklinedash">
                            <canvas width="67" height="30" style="display: inline-block; width: 67px; height: 30px; vertical-align: top;"></canvas>
                        </div>
                    </li>
                    <li class="ms-auto">
                        <span class="counter fw-bold fs-3 font-cyber text-white">{{ $allOrders }}</span>
                    </li>
                </ul>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="white-box analytics-info h-100" style="border-left: 4px solid #ff7ab8 !important;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="box-title text-uppercase small text-muted mb-0" style="letter-spacing: 0.8px;">All Users</h6>
                    <span class="badge rounded-pill" style="background: rgba(255,42,133,0.16); color: #ff7ab8;">
                        <i class="fa-solid fa-users"></i>
                    </span>
                </div>
                <ul class="list-inline two-part d-flex align-items-center mb-0">
                    <li>
                        <div id="sparklinedash2">
                            <canvas width="67" height="30" style="display: inline-block; width: 67px; height: 30px; vertical-align: top;"></canvas>
                        </div>
                    </li>
                    <li class="ms-auto">
                        <span class="counter fw-bold fs-3 font-cyber text-pink-light">{{ $totalUsers }}</span>
                    </li>
                </ul>
            </div>
        </div>
        <div class="col-lg-4 col-md-12">
            <div class="white-box analytics-info h-100" style="border-left: 4px solid #ff2a85 !important;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="box-title text-uppercase small text-muted mb-0" style="letter-spacing: 0.8px;">Total Income</h6>
                    <span class="badge rounded-pill" style="background: rgba(255,42,133,0.16); color: #ff7ab8;">
                        <i class="fa-solid fa-sack-dollar"></i>
                    </span>
                </div>
                <ul class="list-inline two-part d-flex align-items-center mb-0">
                    <li>
                        <div id="sparklinedash3">
                            <canvas width="67" height="30" style="display: inline-block; width: 67px; height: 30px; vertical-align: top;"></canvas>
                        </div>
                    </li>
                    <li class="ms-auto">
                        <span class="counter fw-bold fs-4 font-cyber text-pink">{{ $totalIncome }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Recent Orders Card -->
    <div class="cyber-step-card">
        <div class="cyber-step-header flex-wrap gap-3">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-clock-rotate-left"></i></span>
                <div>
                    <h5 class="cyber-step-title">Recent Orders</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Filter riwayat transaksi berdasarkan bulan</small>
                </div>
            </div>
            <div style="min-width: 200px;">
                <select onchange="FilterOrder()" id="filter_month" class="form-select form-select-sm">
                    @foreach (range(1, 12) as $month)
                        <option value="{{ $month }}" {{ $month == date('m') ? 'selected' : '' }}>
                            {{ date('F', mktime(0, 0, 0, $month, 10)) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle no-wrap text-white">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Email / User / Phone</th>
                            <th>Item</th>
                            <th>Data</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td class="fw-bold text-pink-light">#{{ $order->id }}</td>
                                <td class="txt-oflo">{{ $order->user?->email ?? $order->phone }}</td>
                                <td class="txt-oflo fw-semibold text-white">{{ $order->product?->service?->name }} - {{ $order->product?->item }}</td>
                                <td class="txt-oflo">{{ $order->data }}</td>
                                <td class="txt-oflo fw-bold text-pink-light">{{ $order->total }}</td>
                                <td class="txt-oflo">
                                    <span class="badge rounded-pill" style="background: rgba(255,42,133,0.16); color: #ff7ab8;">
                                        {{ strtoupper($order->status) }}
                                    </span>
                                </td>
                                <td class="txt-oflo small text-muted">{{ $order->created_at }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        function FilterOrder() {
            var month = $('#filter_month').val();
            window.location.href = "{{ route('adminpanel.home') }}?filter_month=" + month;
        }
    </script>
@endsection
