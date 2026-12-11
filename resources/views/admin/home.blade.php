@extends('_lyt.app')

@section('content')
    @php
        $periodLabel = $filterMonth
            ? date('F', mktime(0, 0, 0, $filterMonth, 10))
            : 'Semua Bulan';
        $formattedProfit = $profit < 0
            ? '-Rp. ' . number_format(abs($profit), 0, ',', '.')
            : rupiah($profit);
        $formattedAvgProfit = $avgProfitPerOrder < 0
            ? '-Rp. ' . number_format(abs($avgProfitPerOrder), 0, ',', '.')
            : rupiah($avgProfitPerOrder);
    @endphp

    <!-- Dashboard Header & Period Filter -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold text-white mb-0">
                <i class="fa-solid fa-chart-line text-pink me-2"></i>Dashboard Overview
            </h5>
            <small class="text-muted">Ringkasan transaksi &amp; performa finansial order &bull; Periode: <strong class="text-pink-light">{{ $periodLabel }}</strong></small>
        </div>
        <div style="min-width: 210px;">
            <select onchange="FilterOrder()" id="filter_month" class="form-select form-select-sm" aria-label="Filter Bulan">
                <option value="" {{ $filterMonth === null ? 'selected' : '' }}>Semua Bulan</option>
                @foreach (range(1, 12) as $month)
                    <option value="{{ $month }}" {{ $filterMonth === $month ? 'selected' : '' }}>
                        {{ date('F', mktime(0, 0, 0, $month, 10)) }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Cyber KPI Stat Cards (Overview) -->
    <div class="row g-3 justify-content-center mb-3">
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

    <!-- Order Financial KPI Cards (Omzet, Profit, Avg Margin) -->
    <div class="row g-3 justify-content-center mb-4">
        <div class="col-lg-4 col-md-6">
            <div class="white-box analytics-info h-100" style="border-left: 4px solid #38bdf8 !important;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="box-title text-uppercase small text-muted mb-0" style="letter-spacing: 0.8px;">Omzet</h6>
                    <span class="badge rounded-pill" style="background: rgba(56,189,248,0.16); color: #38bdf8;">
                        <i class="fa-solid fa-coins"></i>
                    </span>
                </div>
                <div class="d-flex align-items-baseline justify-content-between mb-1">
                    <span id="kpi-omzet" class="fw-bold fs-4 font-cyber text-info">{{ rupiah($omzet) }}</span>
                </div>
                <small class="text-muted" style="font-size: 0.76rem;">
                    Penjualan bersih (excl. fee) &bull; {{ $allOrders }} order selesai
                </small>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="white-box analytics-info h-100" style="border-left: 4px solid {{ $profit < 0 ? '#ef4444' : '#22c55e' }} !important;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="box-title text-uppercase small text-muted mb-0" style="letter-spacing: 0.8px;">Profit</h6>
                    <span class="badge rounded-pill" style="background: {{ $profit < 0 ? 'rgba(239,68,68,0.16); color: #f87171;' : 'rgba(34,197,94,0.16); color: #4ade80;' }}">
                        <i class="fa-solid fa-arrow-trend-up"></i>
                    </span>
                </div>
                <div class="d-flex align-items-baseline justify-content-between mb-1">
                    <span id="kpi-profit" class="fw-bold fs-4 font-cyber {{ $profit < 0 ? 'text-danger' : 'text-success' }}">{{ $formattedProfit }}</span>
                </div>
                <small class="text-muted" style="font-size: 0.76rem;">
                    Modal: {{ rupiah($totalCost) }} &bull; {{ $costedOrdersCount }}/{{ $allOrders }} order dgn cost_price
                </small>
            </div>
        </div>
        <div class="col-lg-4 col-md-12">
            <div class="white-box analytics-info h-100" style="border-left: 4px solid #a855f7 !important;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="box-title text-uppercase small text-muted mb-0" style="letter-spacing: 0.8px;">Avg Margin</h6>
                    <span class="badge rounded-pill" style="background: rgba(168,85,247,0.16); color: #c084fc;">
                        <i class="fa-solid fa-percent"></i>
                    </span>
                </div>
                <div class="d-flex align-items-baseline justify-content-between mb-1">
                    <span id="kpi-avg-margin" class="fw-bold fs-4 font-cyber {{ $avgMargin < 0 ? 'text-danger' : 'text-white' }}">{{ number_format($avgMargin, 2, ',', '.') }}%</span>
                </div>
                <small class="text-muted" style="font-size: 0.76rem;">
                    Avg profit / order: {{ $formattedAvgProfit }}
                </small>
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
                    <small class="text-muted" style="font-size: 0.78rem;">10 transaksi terakhir ({{ $periodLabel }})</small>
                </div>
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
                            <th>Profit / Margin</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            @php
                                $orderNetRevenue = max(0, max(0, (int) $order->total) - max(0, (int) $order->fee));
                                $orderHasCost = $order->product !== null && $order->product->cost_price !== null;
                                $orderCost = $orderHasCost ? max(0, (int) $order->product->cost_price) * max(1, (int) $order->quantity) : 0;
                                $orderProfit = $orderHasCost ? ($orderNetRevenue - $orderCost) : null;
                                $orderMargin = ($orderHasCost && $orderNetRevenue > 0) ? round(($orderProfit / $orderNetRevenue) * 100, 2) : null;
                            @endphp
                            <tr>
                                <td class="fw-bold text-pink-light">#{{ $order->id }}</td>
                                <td class="txt-oflo">{{ $order->user?->email ?? $order->phone }}</td>
                                <td class="txt-oflo fw-semibold text-white">{{ $order->product?->service?->name }} - {{ $order->product?->item }}</td>
                                <td class="txt-oflo">{{ $order->data }}</td>
                                <td class="txt-oflo fw-bold text-pink-light" data-order="{{ (int) $order->total }}">{{ rupiah((int) $order->total) }}</td>
                                <td class="txt-oflo" data-order="{{ $orderProfit ?? 0 }}">
                                    @if ($orderHasCost)
                                        <span class="fw-semibold {{ $orderProfit < 0 ? 'text-danger' : 'text-success' }}">
                                            {{ $orderProfit < 0 ? '-Rp. ' . number_format(abs($orderProfit), 0, ',', '.') : rupiah($orderProfit) }}
                                        </span>
                                        @if ($orderMargin !== null)
                                            <span class="badge rounded-pill ms-1" style="background: rgba(168,85,247,0.16); color: #c084fc;">
                                                {{ number_format($orderMargin, 2, ',', '.') }}%
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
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
            if (month) {
                window.location.href = "{{ route('adminpanel.home') }}?filter_month=" + encodeURIComponent(month);
            } else {
                window.location.href = "{{ route('adminpanel.home') }}";
            }
        }
    </script>
@endsection
