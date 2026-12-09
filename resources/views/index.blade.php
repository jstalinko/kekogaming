@extends('layouts.app')

@section('content')
    <div class="container">
        <!-- Hero Banner Carousel -->
        @php
            $heroBanners = getWebBanners();
        @endphp
        @if (count($heroBanners) > 0)
            <div class="cyber-hero-wrap mb-3">
                <div id="cyberHeroCarousel" class="carousel slide" data-bs-ride="carousel">
                    <div class="carousel-indicators">
                        @foreach ($heroBanners as $bIdx => $bItem)
                            <button type="button" data-bs-target="#cyberHeroCarousel" data-bs-slide-to="{{ $bIdx }}"
                                class="{{ $bIdx === 0 ? 'active' : '' }}" aria-current="{{ $bIdx === 0 ? 'true' : 'false' }}"
                                aria-label="Slide {{ $bIdx + 1 }}"></button>
                        @endforeach
                    </div>
                    <div class="carousel-inner">
                        @foreach ($heroBanners as $bIdx => $bItem)
                            <div class="carousel-item {{ $bIdx === 0 ? 'active' : '' }}" data-bs-interval="4500">
                                @if (!empty($bItem['url']))
                                    <a href="{{ $bItem['url'] }}">
                                        <img src="{{ asset($bItem['image']) }}" class="d-block w-100" alt="{{ $bItem['title'] ?? 'Banner ' . ($bIdx + 1) }}">
                                    </a>
                                @else
                                    <img src="{{ asset($bItem['image']) }}" class="d-block w-100" alt="{{ $bItem['title'] ?? 'Banner ' . ($bIdx + 1) }}">
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#cyberHeroCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#cyberHeroCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Next</span>
                    </button>
                </div>
            </div>
        @endif

        <!-- Cyber Info Ticker -->
        <div class="cyber-ticker mb-4">
            <span class="cyber-ticker-badge">
                <i class="fa-solid fa-bullhorn"></i> INFO
            </span>
            <div class="flex-grow-1 overflow-hidden">
                <marquee direction="left" scrollamount="6" onmouseover="this.stop();" onmouseout="this.start();">
                    @foreach (\App\Models\Posts::where('type', 'info')->limit(10)->get() as $ingfo)
                        <span>{{ $ingfo->content }}</span>
                        @if ($loop->remaining !== 0)
                            <span class="text-pink mx-3">&bull;</span>
                        @endif
                    @endforeach
                </marquee>
            </div>
        </div>

        <!-- Populer / Pesanan Terakhir (Xcashshop Featured Grid) -->
        @if ($productPopulers && count($productPopulers) > 0)
            <div class="mb-4" id="populer">
                <div class="cyber-section-title">
                    <span class="cyber-accent-bar"></span>
                    <i class="fa-solid fa-fire-flame-curved"></i>
                    <span>Populer & Pesanan Terakhir</span>
                </div>
                <div class="row g-2 g-md-3">
                    @foreach ($productPopulers as $populer)
                        @if ($populer->product?->item == '' || $populer->product?->item == null)
                            @continue
                        @endif
                        <div class="col-lg-4 col-md-6 col-6">
                            <a href="{{ url('/order/' . $populer->product?->service?->slug) }}" class="cyber-popular-card">
                                <img src="{{ $populer->product?->service?->image ?? 'https://via.placeholder.com/400x400/000000/FFFFFF/?text=No+Stock' }}"
                                    alt="{{ $populer->product?->service?->name }}">
                                <div class="overflow-hidden">
                                    <h6 class="text-white fw-bold mb-1 text-truncate" style="font-size: 0.86rem;">
                                        {{ $populer->product?->service?->name ?? 'Produk tidak tersedia' }}
                                    </h6>
                                    <span class="badge rounded-pill text-truncate mw-100"
                                        style="background: rgba(255, 42, 133, 0.16); color: #ff7ab8; font-size: 0.7rem; font-weight: 600;">
                                        <i class="fa-solid fa-gem me-1"></i>{{ $populer->product?->item ?? 'Produk tidak tersedia' }}
                                    </span>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Interactive Category Pills & Quick Filter -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-3 mb-3">
            <div class="cyber-category-pills" role="tablist">
                <button type="button" class="cyber-pill-btn active" data-cat-target="game" onclick="switchCyberTab(this, 'game')">
                    <i class="fa-solid fa-gamepad"></i> Top Up Game
                </button>
                <button type="button" class="cyber-pill-btn" data-cat-target="lainnya" onclick="switchCyberTab(this, 'lainnya')">
                    <i class="fa-solid fa-tv"></i> Streaming & Voucher
                </button>
                <button type="button" class="cyber-pill-btn" data-cat-target="pulsa" onclick="switchCyberTab(this, 'pulsa')">
                    <i class="fa-solid fa-mobile-screen-button"></i> Pulsa
                </button>
                <button type="button" class="cyber-pill-btn" data-cat-target="paketdata" onclick="switchCyberTab(this, 'paketdata')">
                    <i class="fa-solid fa-wifi"></i> Paket Data
                </button>
                <button type="button" class="cyber-pill-btn" data-cat-target="listrik" onclick="switchCyberTab(this, 'listrik')">
                    <i class="fa-solid fa-bolt"></i> Token Listrik
                </button>
                <button type="button" class="cyber-pill-btn" data-cat-target="all" onclick="switchCyberTab(this, 'all')">
                    <i class="fa-solid fa-layer-group"></i> Semua
                </button>
            </div>

            <div style="min-width: 240px;">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="fa-solid fa-filter"></i></span>
                    <input type="text" id="instantGameFilter" class="form-control" placeholder="Filter cepat nama game..." oninput="filterGamesGrid(this.value)">
                </div>
            </div>
        </div>

        <!-- Streaming Section -->
        <div class="collapse cyber-cat-section mb-4" id="lainnya">
            <div class="cyber-section-title">
                <span class="cyber-accent-bar"></span>
                <i class="fa-solid fa-tv"></i>
                <span>Streaming & Entertainment</span>
            </div>
            <div class="row g-2 g-md-3">
                @foreach ($products as $game)
                    @php
                        if ($game->category !== 'lainnya') {
                            continue;
                        }
                    @endphp
                    <div class="col-lg-2 col-md-3 col-4 cyber-game-col" data-title="{{ strtolower($game->name) }}">
                        <a href="{{ url('/order/' . $game->slug) }}" class="text-decoration-none d-block h-100">
                            <div class="card border-0 card-new cyber-game-card">
                                <div class="game-thumb-wrap">
                                    <img src="{{ $game->image }}" alt="{{ $game->name }}" loading="lazy">
                                </div>
                                <div class="game-card-body">
                                    <p class="game-title">{{ $game->name }}</p>
                                    <p class="game-sub">{{ $game->products?->first()?->name ?? 'Instant' }}</p>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Pulsa Section -->
        <div class="collapse cyber-cat-section mb-4" id="pulsa">
            <div class="cyber-section-title">
                <span class="cyber-accent-bar"></span>
                <i class="fa-solid fa-mobile-screen-button"></i>
                <span>Pulsa Reguler</span>
            </div>
            <div class="row g-2 g-md-3">
                @foreach ($products as $game)
                    @php
                        if ($game->category !== 'pulsa') {
                            continue;
                        }
                    @endphp
                    <div class="col-lg-2 col-md-3 col-4 cyber-game-col" data-title="{{ strtolower($game->name) }}">
                        <a href="{{ url('/order/' . $game->slug) }}" class="text-decoration-none d-block h-100">
                            <div class="card border-0 card-new cyber-game-card">
                                <div class="game-thumb-wrap">
                                    <img src="{{ $game->image }}" alt="{{ $game->name }}" loading="lazy">
                                </div>
                                <div class="game-card-body">
                                    <p class="game-title">{{ $game->name }}</p>
                                    <p class="game-sub">{{ $game->products?->first()?->name ?? 'All Operator' }}</p>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Paket Data Section -->
        <div class="collapse cyber-cat-section mb-4" id="paketdata">
            <div class="cyber-section-title">
                <span class="cyber-accent-bar"></span>
                <i class="fa-solid fa-wifi"></i>
                <span>Paket Data Internet</span>
            </div>
            <div class="row g-2 g-md-3">
                @foreach ($products as $game)
                    @php
                        if ($game->category !== 'paket-internet') {
                            continue;
                        }
                    @endphp
                    <div class="col-lg-2 col-md-3 col-4 cyber-game-col" data-title="{{ strtolower($game->name) }}">
                        <a href="{{ url('/order/' . $game->slug) }}" class="text-decoration-none d-block h-100">
                            <div class="card border-0 card-new cyber-game-card">
                                <div class="game-thumb-wrap">
                                    <img src="{{ $game->image }}" alt="{{ $game->name }}" loading="lazy">
                                </div>
                                <div class="game-card-body">
                                    <p class="game-title">{{ $game->name }}</p>
                                    <p class="game-sub">{{ $game->products?->first()?->name ?? 'Kuota Data' }}</p>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Token Listrik Section -->
        <div class="collapse cyber-cat-section mb-4" id="listrik">
            <div class="cyber-section-title">
                <span class="cyber-accent-bar"></span>
                <i class="fa-solid fa-bolt"></i>
                <span>Token Listrik PLN</span>
            </div>
            <div class="row g-2 g-md-3">
                @foreach ($products as $game)
                    @php
                        if ($game->category !== 'token') {
                            continue;
                        }
                    @endphp
                    <div class="col-lg-2 col-md-3 col-4 cyber-game-col" data-title="{{ strtolower($game->name) }}">
                        <a href="{{ url('/order/' . $game->slug) }}" class="text-decoration-none d-block h-100">
                            <div class="card border-0 card-new cyber-game-card">
                                <div class="game-thumb-wrap">
                                    <img src="{{ $game->image }}" alt="{{ $game->name }}" loading="lazy">
                                </div>
                                <div class="game-card-body">
                                    <p class="game-title">{{ $game->name }}</p>
                                    <p class="game-sub">{{ $game->products?->first()?->name ?? 'Token PLN' }}</p>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Game Top Up Section (Default Active) -->
        <div class="collapse show cyber-cat-section mb-4" id="game">
            <div class="cyber-section-title">
                <span class="cyber-accent-bar"></span>
                <i class="fa-solid fa-gamepad"></i>
                <span>Top Up Game</span>
            </div>
            <div class="row g-2 g-md-3">
                @foreach ($products as $game)
                    @php
                        if ($game->category !== 'game') {
                            continue;
                        }
                    @endphp
                    <div class="col-lg-2 col-md-3 col-4 cyber-game-col" data-title="{{ strtolower($game->name) }}">
                        <a href="{{ url('/order/' . $game->slug) }}" class="text-decoration-none d-block h-100">
                            <div class="card border-0 card-new cyber-game-card">
                                <div class="game-thumb-wrap">
                                    <img src="{{ $game->image }}" alt="{{ $game->name }}" loading="lazy">
                                </div>
                                <div class="game-card-body">
                                    <p class="game-title">{{ $game->name }}</p>
                                    <p class="game-sub">{{ $game->products?->first()?->name ?? 'Top Up Instant' }}</p>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Artikel & Berita Terbaru (Xcashshop Style Blog Section) -->
        @php
            $latestPosts = \App\Models\Posts::where('type', 'post')->orderBy('id', 'desc')->limit(4)->get();
        @endphp
        @if ($latestPosts && $latestPosts->count() > 0)
            <div class="mt-5 mb-3" id="artikel">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end mb-3">
                    <div>
                        <div class="cyber-section-title mb-1 pb-0">
                            <span class="cyber-accent-bar"></span>
                            <i class="fa-solid fa-newspaper"></i>
                            <span>Artikel Terbaru</span>
                        </div>
                        <p class="text-muted small mb-0">Berita game, tips, event, dan informasi promo menarik terbaru</p>
                    </div>
                </div>

                <div class="row g-2 g-md-3">
                    @foreach ($latestPosts as $artikel)
                        @php
                            $extractedImg = null;
                            if (preg_match('/<img[^>]+src=[\'"]([^\'"]+)[\'"][^>]*>/i', $artikel->content, $matches)) {
                                $extractedImg = $matches[1];
                            }
                        @endphp
                        <div class="col-lg-3 col-md-6 col-6">
                            <a href="{{ url('/p/' . $artikel->slug) }}" class="cyber-article-card">
                                <div class="cyber-article-thumb">
                                    <span class="cyber-article-badge">
                                        <i class="fa-solid fa-bolt me-1"></i>NEWS & PROMO
                                    </span>
                                    @if ($extractedImg)
                                        <img src="{{ $extractedImg }}" alt="{{ $artikel->title }}" loading="lazy">
                                    @else
                                        <div class="cyber-article-placeholder-icon">
                                            <i class="fa-solid fa-gamepad"></i>
                                        </div>
                                    @endif
                                </div>
                                <div class="cyber-article-body">
                                    <div class="cyber-article-meta">
                                        <span>
                                            <i class="fa-regular fa-calendar text-pink me-1"></i>
                                            {{ $artikel->created_at ? $artikel->created_at->format('d M Y') : date('d M Y') }}
                                        </span>
                                        <span>&bull;</span>
                                        <span>
                                            <i class="fa-regular fa-clock text-pink me-1"></i>
                                            {{ $artikel->created_at ? $artikel->created_at->diffForHumans() : 'Terbaru' }}
                                        </span>
                                    </div>
                                    <h5 class="cyber-article-title">{{ $artikel->title }}</h5>
                                    <p class="cyber-article-excerpt">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($artikel->content), 115) }}
                                    </p>
                                    <div class="cyber-article-readmore">
                                        <span>Baca Selengkapnya</span>
                                        <i class="fa-solid fa-arrow-right-long"></i>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection

@section('js')
    <script>
        function switchCyberTab(btn, targetId) {
            $('.cyber-pill-btn').removeClass('active');
            $(btn).addClass('active');

            if (targetId === 'all') {
                $('.cyber-cat-section').addClass('show');
            } else {
                $('.cyber-cat-section').removeClass('show');
                $('#' + targetId).addClass('show');
            }
        }

        function filterGamesGrid(query) {
            var q = (query || '').toLowerCase().trim();
            if (q.length > 0) {
                $('.cyber-cat-section').addClass('show');
            }
            $('.cyber-game-col').each(function() {
                var title = $(this).data('title') || '';
                if (title.indexOf(q) !== -1) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }
    </script>
@endsection
