@extends('layouts.app')

@section('content')
    <div class="container my-3">
        <div class="row g-4">
            <!-- Main Article Content -->
            <div class="col-lg-8">
                <div class="cyber-step-card">
                    <div class="cyber-step-header flex-wrap gap-2">
                        <div class="cyber-step-title-group">
                            <span class="cyber-step-number"><i class="fa-solid fa-newspaper"></i></span>
                            <div>
                                <span class="badge rounded-pill mb-1" style="background: rgba(255,42,133,0.16); color: #ff7ab8; font-size: 0.68rem;">
                                    {{ strtoupper($post->type ?? 'ARTIKEL') }}
                                </span>
                                <h4 class="cyber-step-title mb-0">{{ $post->title }}</h4>
                            </div>
                        </div>
                        @if ($post->created_at)
                            <small class="text-muted">
                                <i class="fa-regular fa-calendar text-pink me-1"></i>{{ $post->created_at->format('d M Y') }}
                            </small>
                        @endif
                    </div>
                    <div class="card-body p-4 p-md-5 text-white" style="min-height: 380px; line-height: 1.8;">
                        {!! $post->content !!}
                    </div>
                </div>
            </div>

            <!-- Sidebar: Artikel Terbaru Lainnya -->
            <div class="col-lg-4">
                <div class="cyber-step-card" style="position: sticky; top: 88px;">
                    <div class="cyber-step-header">
                        <div class="cyber-step-title-group">
                            <span class="cyber-step-number"><i class="fa-solid fa-bolt"></i></span>
                            <h5 class="cyber-step-title mb-0">Artikel Terbaru</h5>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        @php
                            $otherPosts = \App\Models\Posts::where('type', 'post')
                                ->where('id', '!=', $post->id ?? 0)
                                ->orderBy('id', 'desc')
                                ->limit(5)
                                ->get();
                        @endphp
                        @forelse ($otherPosts as $op)
                            <a href="{{ url('/p/' . $op->slug) }}" class="cyber-popular-card mb-2">
                                <div class="cyber-step-number" style="width: 42px; height: 42px; font-size: 0.9rem;">
                                    <i class="fa-solid fa-newspaper"></i>
                                </div>
                                <div class="overflow-hidden">
                                    <h6 class="text-white fw-bold mb-1 text-truncate" style="font-size: 0.85rem;">{{ $op->title }}</h6>
                                    <small class="text-muted" style="font-size: 0.72rem;">
                                        <i class="fa-regular fa-clock text-pink me-1"></i>{{ $op->created_at ? $op->created_at->diffForHumans() : 'Terbaru' }}
                                    </small>
                                </div>
                            </a>
                        @empty
                            <p class="text-muted small text-center my-3">Belum ada artikel lainnya.</p>
                        @endforelse

                        <div class="mt-3 pt-2 border-top" style="border-color: rgba(255,255,255,0.08) !important;">
                            <a href="{{ url('/') }}" class="btn btn-primary btn-sm w-100">
                                <i class="fa-solid fa-gamepad me-1"></i> Top Up Game Sekarang
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
