@extends('_lyt.app')

@section('content')
    <div class="cyber-step-card">
        <div class="cyber-step-header">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-newspaper"></i></span>
                <h5 class="cyber-step-title mb-0">{{ $isEdit ? 'Edit Post' : 'Add Post' }}</h5>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <form @if ($isEdit) action="/adminpanel/posts/{{ $edit->id }}/edit" @else action="/adminpanel/posts/add" @endif method="post">
                @csrf
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="type" class="form-label small fw-semibold text-light">Post Type</label>
                        <select name="type" id="type" class="form-select">
                            <option value="post" @if ($isEdit && $edit->type == 'post') selected @endif>Post / Article</option>
                            <option value="page" @if ($isEdit && $edit->type == 'page') selected @endif>Static Page</option>
                            <option value="info" @if ($isEdit && $edit->type == 'info') selected @endif>Running Info</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label for="title" class="form-label small fw-semibold text-light">Title</label>
                        <input type="text" name="title" id="title" class="form-control" placeholder="Masukkan judul"
                            @if ($isEdit) value="{{ $edit->title }}" @endif>
                    </div>
                </div>
                <div class="mb-4">
                    <label for="content" class="form-label small fw-semibold text-light">Content</label>
                    <textarea name="content" id="content" rows="6" class="form-control">@if ($isEdit){!! $edit->content !!}@endif</textarea>
                </div>
                <button type="submit" class="btn btn-primary px-4 py-2">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Post
                </button>
            </form>
        </div>
    </div>
@endsection
