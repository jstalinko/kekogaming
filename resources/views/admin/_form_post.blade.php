@extends('_lyt.app')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
    <style>
        .editor-mode-switch {
            display: inline-flex;
            background: #0d0d15;
            border: 1px solid rgba(255, 42, 133, 0.3);
            border-radius: 999px;
            padding: 3px;
            gap: 4px;
        }

        .editor-mode-btn {
            border: none;
            background: transparent;
            color: #c5c5d8;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.35rem 0.9rem;
            border-radius: 999px;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .editor-mode-btn:hover {
            color: #ffffff;
        }

        .editor-mode-btn.active {
            background: linear-gradient(135deg, #ff2a85 0%, #d91b6b 100%);
            color: #ffffff;
            box-shadow: 0 3px 12px rgba(255, 42, 133, 0.35);
        }

        /* Dark Cyber theme overrides for Summernote Lite */
        .note-editor.note-frame {
            border: 1px solid rgba(255, 42, 133, 0.3) !important;
            border-radius: 12px !important;
            overflow: hidden;
            background: #0d0d15 !important;
        }

        .note-editor .note-toolbar {
            background: #161624 !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
            padding: 6px 8px !important;
        }

        .note-editor .note-btn {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: #f4f4f8 !important;
            border-radius: 6px !important;
        }

        .note-editor .note-btn:hover,
        .note-editor .note-btn.active {
            background: rgba(255, 42, 133, 0.25) !important;
            border-color: rgba(255, 42, 133, 0.55) !important;
            color: #ffffff !important;
        }

        .note-editor .note-editing-area .note-editable {
            background: #0d0d15 !important;
            color: #f4f4f8 !important;
            min-height: 260px;
            padding: 1rem !important;
            line-height: 1.7;
        }

        .note-editor .note-statusbar {
            background: #161624 !important;
            border-top: 1px solid rgba(255, 255, 255, 0.08) !important;
        }

        .note-editor .note-dropdown-menu {
            background: #161624 !important;
            border: 1px solid rgba(255, 42, 133, 0.3) !important;
            color: #f4f4f8 !important;
        }

        .note-editor .note-dropdown-item,
        .note-editor .note-dropdown-menu a {
            color: #e4e4f0 !important;
        }

        .note-editor .note-dropdown-item:hover,
        .note-editor .note-dropdown-menu a:hover {
            background: rgba(255, 42, 133, 0.2) !important;
            color: #ffffff !important;
        }

        /* Fallback native rich editor styling */
        .fallback-rich-toolbar {
            background: #161624;
            border: 1px solid rgba(255, 42, 133, 0.3);
            border-bottom: none;
            border-radius: 12px 12px 0 0;
            padding: 0.5rem;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .fallback-rich-area {
            background: #0d0d15;
            color: #f4f4f8;
            border: 1px solid rgba(255, 42, 133, 0.3);
            border-radius: 0 0 12px 12px;
            min-height: 260px;
            padding: 1rem;
            outline: none;
            line-height: 1.7;
        }
    </style>

    <div class="cyber-step-card">
        <div class="cyber-step-header">
            <div class="cyber-step-title-group">
                <span class="cyber-step-number"><i class="fa-solid fa-newspaper"></i></span>
                <h5 class="cyber-step-title mb-0">{{ $isEdit ? 'Edit Post' : 'Add Post' }}</h5>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <form id="postForm" @if ($isEdit) action="/adminpanel/posts/{{ $edit->id }}/edit" @else action="/adminpanel/posts/add" @endif method="post">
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
                            @if ($isEdit) value="{{ $edit->title }}" @endif required>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <label for="content" class="form-label small fw-semibold text-light mb-0">Content</label>
                        <div class="editor-mode-switch" role="group" aria-label="Editor Mode">
                            <button type="button" id="btnModeTextarea" class="editor-mode-btn active" data-editor-mode="textarea">
                                <i class="fa-solid fa-code me-1"></i> Textarea
                            </button>
                            <button type="button" id="btnModeRich" class="editor-mode-btn" data-editor-mode="rich">
                                <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Rich Editor
                            </button>
                        </div>
                    </div>

                    <textarea name="content" id="content" rows="10" class="form-control font-monospace"
                        placeholder="Tulis konten teks atau HTML di sini...">{{ old('content', $isEdit ? $edit->content : '') }}</textarea>

                    <div id="richEditorWrapper" class="d-none">
                        <div id="richEditorTarget"></div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary px-4 py-2">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Post
                </button>
            </form>
        </div>
    </div>
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
    <script>
        $(document).ready(function() {
            var currentMode = 'textarea';
            var richInitialized = false;
            var usingFallbackRich = false;

            var $textarea = $('#content');
            var $richWrapper = $('#richEditorWrapper');
            var $richTarget = $('#richEditorTarget');

            function initRichEditor(initialHtml) {
                if (richInitialized) {
                    setRichContent(initialHtml);
                    return;
                }

                if ($.fn.summernote) {
                    $richTarget.summernote({
                        height: 280,
                        placeholder: 'Tulis konten dengan Rich Editor...',
                        toolbar: [
                            ['style', ['style']],
                            ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
                            ['color', ['color']],
                            ['para', ['ul', 'ol', 'paragraph']],
                            ['table', ['table']],
                            ['insert', ['link', 'picture', 'hr']],
                            ['view', ['fullscreen', 'codeview']]
                        ],
                        callbacks: {
                            onChange: function(contents) {
                                if (currentMode === 'rich') {
                                    $textarea.val(contents);
                                }
                            }
                        }
                    });
                    $richTarget.summernote('code', initialHtml || '');
                    usingFallbackRich = false;
                } else {
                    usingFallbackRich = true;
                    $richTarget.html(
                        '<div class="fallback-rich-toolbar">' +
                            '<button type="button" class="btn btn-sm btn-outline-light" data-cmd="bold"><i class="fa-solid fa-bold"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-outline-light" data-cmd="italic"><i class="fa-solid fa-italic"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-outline-light" data-cmd="underline"><i class="fa-solid fa-underline"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-outline-light" data-cmd="insertUnorderedList"><i class="fa-solid fa-list-ul"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-outline-light" data-cmd="insertOrderedList"><i class="fa-solid fa-list-ol"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-outline-light" data-cmd="formatBlock" data-val="H3">H3</button>' +
                            '<button type="button" class="btn btn-sm btn-outline-light" data-cmd="formatBlock" data-val="P">P</button>' +
                        '</div>' +
                        '<div id="fallbackRichEditable" class="fallback-rich-area" contenteditable="true"></div>'
                    );
                    $('#fallbackRichEditable').html(initialHtml || '').on('input', function() {
                        if (currentMode === 'rich') {
                            $textarea.val($(this).html());
                        }
                    });
                    $richTarget.on('click', '.fallback-rich-toolbar button', function() {
                        var cmd = $(this).data('cmd');
                        var val = $(this).data('val') || null;
                        document.execCommand(cmd, false, val);
                        $('#fallbackRichEditable').trigger('input').focus();
                    });
                }

                richInitialized = true;
            }

            function getRichContent() {
                if (!richInitialized) {
                    return $textarea.val();
                }
                if (usingFallbackRich) {
                    return $('#fallbackRichEditable').html();
                }
                return $richTarget.summernote('code');
            }

            function setRichContent(html) {
                if (!richInitialized) {
                    return;
                }
                if (usingFallbackRich) {
                    $('#fallbackRichEditable').html(html || '');
                } else {
                    $richTarget.summernote('code', html || '');
                }
            }

            function switchEditorMode(mode) {
                if (mode === currentMode) {
                    return;
                }

                if (mode === 'rich') {
                    var rawHtml = $textarea.val();
                    $textarea.addClass('d-none');
                    $richWrapper.removeClass('d-none');
                    initRichEditor(rawHtml);
                } else {
                    var richHtml = getRichContent();
                    $textarea.val(richHtml);
                    $richWrapper.addClass('d-none');
                    $textarea.removeClass('d-none');
                }

                currentMode = mode;
                $('.editor-mode-btn').removeClass('active');
                $('.editor-mode-btn[data-editor-mode="' + mode + '"]').addClass('active');
            }

            $('.editor-mode-btn').on('click', function() {
                switchEditorMode($(this).data('editor-mode'));
            });

            $('#postForm').on('submit', function() {
                if (currentMode === 'rich' && richInitialized) {
                    $textarea.val(getRichContent());
                }
            });
        });
    </script>
@endsection
