@extends('layouts.app')

@section('css')
    <style>
        .leaderboard-podium-card {
            background: linear-gradient(155deg, rgba(25, 25, 40, 0.96) 0%, rgba(13, 13, 22, 0.98) 100%);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 1.5rem 1.25rem;
            text-align: center;
            position: relative;
            overflow: hidden;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
            height: 100%;
        }

        .leaderboard-podium-card:hover {
            transform: translateY(-4px);
        }

        .leaderboard-podium-card.rank-1 {
            background: linear-gradient(155deg, rgba(255, 193, 7, 0.16) 0%, rgba(255, 42, 133, 0.12) 48%, rgba(16, 16, 26, 0.98) 100%);
            border-color: rgba(255, 193, 7, 0.55);
            box-shadow: 0 14px 36px rgba(255, 193, 7, 0.14), 0 0 24px rgba(255, 42, 133, 0.16);
        }

        .leaderboard-podium-card.rank-2 {
            background: linear-gradient(155deg, rgba(192, 200, 214, 0.13) 0%, rgba(16, 16, 26, 0.98) 100%);
            border-color: rgba(192, 200, 214, 0.42);
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.45);
        }

        .leaderboard-podium-card.rank-3 {
            background: linear-gradient(155deg, rgba(205, 127, 50, 0.15) 0%, rgba(16, 16, 26, 0.98) 100%);
            border-color: rgba(205, 127, 50, 0.45);
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.45);
        }

        .podium-rank-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 0.3rem 0.85rem;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.6px;
            margin-bottom: 0.85rem;
        }

        .rank-1 .podium-rank-pill {
            background: rgba(255, 193, 7, 0.22);
            color: #ffd859;
            border: 1px solid rgba(255, 193, 7, 0.5);
        }

        .rank-2 .podium-rank-pill {
            background: rgba(203, 213, 225, 0.18);
            color: #e2e8f0;
            border: 1px solid rgba(203, 213, 225, 0.4);
        }

        .rank-3 .podium-rank-pill {
            background: rgba(205, 127, 50, 0.22);
            color: #f3b375;
            border: 1px solid rgba(205, 127, 50, 0.45);
        }

        .podium-avatar {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 0.85rem;
            display: block;
        }

        .rank-1 .podium-avatar {
            width: 84px;
            height: 84px;
            border: 3px solid #ffc107;
            box-shadow: 0 0 22px rgba(255, 193, 7, 0.4);
        }

        .rank-2 .podium-avatar {
            border: 3px solid #cbd5e1;
        }

        .rank-3 .podium-avatar {
            border: 3px solid #cd7f32;
        }

        .period-filter-btn {
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 0.4rem 1rem;
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #d0d0e0;
            background: rgba(255, 255, 255, 0.03);
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .period-filter-btn:hover {
            border-color: rgba(255, 42, 133, 0.55);
            color: #fff;
            background: rgba(255, 42, 133, 0.14);
        }

        .period-filter-btn.active {
            background: linear-gradient(135deg, #ff2a85 0%, #d91b6b 100%);
            border-color: #ff2a85;
            color: #fff;
            box-shadow: 0 4px 16px rgba(255, 42, 133, 0.35);
        }

        .leaderboard-rank-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 34px;
            border-radius: 10px;
            font-weight: 800;
            font-size: 0.85rem;
        }

        .leaderboard-row-self > td {
            background: rgba(255, 42, 133, 0.11) !important;
        }
    </style>
@endsection

@section('content')
    @php
        $periodLabels = [
            'all' => 'Semua Waktu',
            'month' => 'Bulan Ini',
            'week' => 'Minggu Ini',
            'today' => 'Hari Ini',
        ];
        $currentPeriodLabel = $periodLabels[$period] ?? 'Semua Waktu';
    @endphp

    <div class="container">
        <!-- Leaderboard Header & Period Filter -->
        <div class="cyber-step-card mb-4">
            <div class="cyber-step-header flex-wrap gap-3">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa-solid fa-trophy"></i></span>
                    <div>
                        <h5 class="cyber-step-title">Top Spender Leaderboard</h5>
                        <small class="text-muted" style="font-size: 0.78rem;">
                            Peringkat member dengan total belanja tertinggi ({{ $currentPeriodLabel }})
                        </small>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @foreach ($periodLabels as $key => $label)
                        <a href="{{ route('leaderboard', ['period' => $key]) }}"
                            class="period-filter-btn {{ $period === $key ? 'active' : '' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            @if ($userSummary !== null)
                <div class="card-body px-3 px-md-4 py-3 border-top" style="border-color: rgba(255,255,255,0.07) !important;">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 rounded-3"
                        style="background: rgba(255, 42, 133, 0.08); border: 1px solid rgba(255, 42, 133, 0.28);">
                        <div class="d-flex align-items-center gap-3">
                            <img src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name) }}&background=ff2a85&color=fff"
                                alt="{{ auth()->user()->name }}" width="44" height="44" class="rounded-circle"
                                style="border: 2px solid #ff2a85;">
                            <div>
                                <small class="text-muted d-block" style="font-size: 0.74rem;">PERINGKAT ANDA ({{ strtoupper($currentPeriodLabel) }})</small>
                                <span class="fw-bold text-white">{{ auth()->user()->name }}</span>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-4">
                            <div class="text-center">
                                <small class="text-muted d-block" style="font-size: 0.72rem;">Peringkat</small>
                                <span class="fw-bold font-cyber text-pink-light fs-5">
                                    {{ $userSummary['rank'] ? '#' . $userSummary['rank'] : '-' }}
                                </span>
                            </div>
                            <div class="text-center">
                                <small class="text-muted d-block" style="font-size: 0.72rem;">Transaksi</small>
                                <span class="fw-bold text-white fs-6">{{ number_format($userSummary['total_orders']) }}x</span>
                            </div>
                            <div class="text-end">
                                <small class="text-muted d-block" style="font-size: 0.72rem;">Total Belanja</small>
                                <span class="fw-bold font-cyber text-warning fs-5">{{ rupiah($userSummary['total_spend']) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Top 3 Podium -->
        @if ($topThree->count() > 0)
            <div class="row g-3 g-md-4 mb-4 align-items-end justify-content-center">
                @php
                    $podiumOrder = [];
                    if ($topThree->has(1)) {
                        $podiumOrder[] = ['rank' => 2, 'item' => $topThree->get(1), 'orderClass' => 'order-2 order-md-1'];
                    }
                    if ($topThree->has(0)) {
                        $podiumOrder[] = ['rank' => 1, 'item' => $topThree->get(0), 'orderClass' => 'order-1 order-md-2'];
                    }
                    if ($topThree->has(2)) {
                        $podiumOrder[] = ['rank' => 3, 'item' => $topThree->get(2), 'orderClass' => 'order-3 order-md-3'];
                    }
                @endphp

                @foreach ($podiumOrder as $slot)
                    @php
                        $rank = $slot['rank'];
                        $sp = $slot['item'];
                        $avatarBg = $rank === 1 ? 'ffc107' : ($rank === 2 ? '64748b' : 'b45309');
                        $avatarColor = $rank === 1 ? '111111' : 'ffffff';
                    @endphp
                    <div class="col-md-4 {{ $slot['orderClass'] }}">
                        <div class="leaderboard-podium-card rank-{{ $rank }}">
                            <div class="podium-rank-pill">
                                @if ($rank === 1)
                                    <i class="fa-solid fa-crown"></i> TOP #1 SPENDER
                                @elseif ($rank === 2)
                                    <i class="fa-solid fa-medal"></i> TOP #2 SPENDER
                                @else
                                    <i class="fa-solid fa-award"></i> TOP #3 SPENDER
                                @endif
                            </div>

                            <img src="https://ui-avatars.com/api/?name={{ urlencode($sp->name) }}&background={{ $avatarBg }}&color={{ $avatarColor }}&size=128"
                                alt="{{ $sp->name }}" class="podium-avatar">

                            <h5 class="fw-bold text-white mb-1 text-truncate">{{ $sp->name }}</h5>

                            <div class="mb-3">
                                @if ($sp->level === 'reseller')
                                    <span class="badge rounded-pill px-3" style="background: rgba(255,42,133,0.2); color: #ff7ab8; font-size: 0.7rem;">
                                        <i class="fa-solid fa-star me-1"></i>RESELLER
                                    </span>
                                @elseif ($sp->level === 'admin')
                                    <span class="badge rounded-pill bg-primary px-3" style="font-size: 0.7rem;">ADMIN</span>
                                @else
                                    <span class="badge rounded-pill px-3" style="background: rgba(255,255,255,0.08); color: #d0d0e0; font-size: 0.7rem;">MEMBER</span>
                                @endif
                            </div>

                            <div class="p-2 rounded-3" style="background: rgba(0,0,0,0.28); border: 1px solid rgba(255,255,255,0.06);">
                                <small class="text-muted d-block" style="font-size: 0.72rem;">Total Belanja</small>
                                <div class="fw-bold font-cyber {{ $rank === 1 ? 'text-warning fs-5' : 'text-pink-light fs-6' }}">
                                    {{ rupiah((int) $sp->total_spend) }}
                                </div>
                                <small class="text-muted" style="font-size: 0.72rem;">
                                    {{ number_format((int) $sp->total_orders) }} transaksi sukses
                                </small>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Full Top 20 Leaderboard Table -->
        <div class="cyber-step-card">
            <div class="cyber-step-header">
                <div class="cyber-step-title-group">
                    <span class="cyber-step-number"><i class="fa-solid fa-ranking-star"></i></span>
                    <div>
                        <h5 class="cyber-step-title">Peringkat Top 20 Spender</h5>
                        <small class="text-muted" style="font-size: 0.76rem;">
                            Dihitung dari seluruh pesanan lunas akun member &amp; reseller
                        </small>
                    </div>
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                @if ($spenders->isEmpty())
                    <div class="text-center py-5">
                        <i class="fa-solid fa-trophy text-pink fs-1 mb-3 d-block opacity-75"></i>
                        <h6 class="fw-bold text-white mb-1">Belum Ada Data Leaderboard</h6>
                        <p class="text-muted small mb-3">
                            Belum ada transaksi member yang selesai untuk periode <strong>{{ $currentPeriodLabel }}</strong>.
                        </p>
                        <a href="{{ url('/') }}" class="btn btn-primary btn-sm rounded-pill px-4">
                            <i class="fa-solid fa-gamepad me-1"></i> Mulai Top Up Sekarang
                        </a>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle text-white mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 80px;">Rank</th>
                                    <th>Pengguna</th>
                                    <th>Tier</th>
                                    <th class="text-center">Total Transaksi</th>
                                    <th class="text-end">Total Belanja</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($spenders as $index => $spender)
                                    @php
                                        $rank = $index + 1;
                                        $isSelf = auth()->check() && (int) auth()->id() === (int) $spender->id;
                                    @endphp
                                    <tr class="{{ $isSelf ? 'leaderboard-row-self' : '' }}">
                                        <td>
                                            @if ($rank === 1)
                                                <span class="leaderboard-rank-badge" style="background: rgba(255,193,7,0.22); color: #ffd859; border: 1px solid rgba(255,193,7,0.5);">
                                                    <i class="fa-solid fa-crown"></i>
                                                </span>
                                            @elseif ($rank === 2)
                                                <span class="leaderboard-rank-badge" style="background: rgba(203,213,225,0.18); color: #e2e8f0; border: 1px solid rgba(203,213,225,0.4);">
                                                    #2
                                                </span>
                                            @elseif ($rank === 3)
                                                <span class="leaderboard-rank-badge" style="background: rgba(205,127,50,0.22); color: #f3b375; border: 1px solid rgba(205,127,50,0.45);">
                                                    #3
                                                </span>
                                            @else
                                                <span class="leaderboard-rank-badge" style="background: rgba(255,255,255,0.05); color: #b8b8cc;">
                                                    #{{ $rank }}
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="https://ui-avatars.com/api/?name={{ urlencode($spender->name) }}&background=ff2a85&color=fff"
                                                    alt="{{ $spender->name }}" width="34" height="34" class="rounded-circle"
                                                    style="border: 1px solid rgba(255,42,133,0.45);">
                                                <div>
                                                    <span class="fw-bold text-white">{{ $spender->name }}</span>
                                                    @if ($isSelf)
                                                        <span class="badge rounded-pill ms-1" style="background: rgba(255,42,133,0.25); color: #ff7ab8; font-size: 0.65rem;">Anda</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if ($spender->level === 'reseller')
                                                <span class="badge rounded-pill px-3" style="background: rgba(255,42,133,0.18); color: #ff7ab8;">RESELLER</span>
                                            @elseif ($spender->level === 'admin')
                                                <span class="badge rounded-pill bg-primary px-3">ADMIN</span>
                                            @else
                                                <span class="badge rounded-pill bg-secondary px-3">MEMBER</span>
                                            @endif
                                        </td>
                                        <td class="text-center fw-semibold text-light">
                                            {{ number_format((int) $spender->total_orders) }}x
                                        </td>
                                        <td class="text-end fw-bold font-cyber {{ $rank === 1 ? 'text-warning' : 'text-pink-light' }}">
                                            {{ rupiah((int) $spender->total_spend) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
