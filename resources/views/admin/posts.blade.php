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
                <span class="cyber-step-number"><i class="fa-solid fa-newspaper"></i></span>
                <div>
                    <h5 class="cyber-step-title">All Posts & Announcements</h5>
                    <small class="text-muted" style="font-size: 0.78rem;">Kelola halaman statis, artikel, dan teks pengumuman</small>
                </div>
            </div>
            <a href="/adminpanel/posts/add" class="btn btn-sm btn-primary px-3">
                <i class="fa fa-plus me-1"></i> Add Post
            </a>
        </div>
        <div class="card-body p-3 p-md-4 table-responsive">
            <table class="table table-hover align-middle text-white">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Content Preview</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($posts as $p)
                        <tr>
                            <td class="text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <a href="/p/{{ $p->slug }}" target="_blank" class="fw-bold text-pink-light text-decoration-none">
                                    {{ $p->title }} <i class="fa fa-external-link-alt ms-1 small"></i>
                                </a>
                            </td>
                            <td>
                                <span class="badge rounded-pill" style="background: rgba(255,42,133,0.16); color: #ff7ab8;">
                                    {{ strtoupper($p->type) }}
                                </span>
                            </td>
                            <td class="text-muted small">{{ substr(strip_tags($p->content), 0, 60) }}...</td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="/adminpanel/posts/{{ $p->id }}/edit" class="btn btn-sm btn-primary">Edit</a>
                                    <form method="POST" action="{{ route('adminpanel.posts.delete', $p->id) }}" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus post ini?')">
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
