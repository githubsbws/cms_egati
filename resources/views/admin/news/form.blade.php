@extends('admin.layouts.mainlayout')

@php
    $pageTitle = $post->exists ? __('admin/news.edit') : __('admin/news.add');
    $mainLocale = $defaultLocale ?? $languages->first()?->code;
@endphp

@section('title', $pageTitle)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">{{ __('admin/menuleft.home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.news.index') }}">{{ __('admin/menuleft.news_sub.news') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
@endsection

@section('content')
    @include('admin.layouts.partials.alerts')

    @if ($post->reject_reason && $post->status === 'draft')
        <div class="alert alert-warning">
            <strong>{{ __('admin/news.sent_back') }}</strong>
            <div class="mt-1" style="white-space: pre-line;">{{ $post->reject_reason }}</div>
        </div>
    @endif
    @if ($post->status === 'published' && ! $canApprove)
        <div class="alert alert-info mb-3">{{ __('admin/news.edit_published_notice') }}</div>
    @endif

    <form method="POST" action="{{ $post->exists ? route('admin.news.update', $post) : route('admin.news.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($post->exists)
            @method('PUT')
        @endif
        {{-- Pressing Enter in a text box uses the first submit button: keep the post in its current status, never publish by accident --}}
        <button type="submit" name="action" value="{{ match ($post->status ?? 'draft') { 'published' => $canApprove ? 'publish' : 'submit', 'pending' => 'submit', default => 'draft' } }}" class="d-none" tabindex="-1" aria-hidden="true"></button>

        <div class="row g-3">
            {{-- Left: content per language --}}
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs" role="tablist">
                            @foreach ($languages as $language)
                                @php
                                    $tabHasError = collect(['title', 'slug', 'excerpt', 'content', 'pdf'])
                                        ->contains(fn ($field) => $errors->has("translations.{$language->code}.{$field}"));
                                @endphp
                                <li class="nav-item" role="presentation">
                                    <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }} {{ $tabHasError ? 'text-danger' : '' }}"
                                            data-bs-toggle="tab" data-bs-target="#lang-{{ $language->code }}" role="tab">
                                        {{ $language->native_name }}
                                        @if ($language->code === $mainLocale)
                                            <span class="text-danger">*</span>
                                        @endif
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="card-body border-bottom">
                        @php $mode = old('content_type', $post->content_type ?? 'text'); @endphp
                        <label class="form-label d-block">{{ __('admin/news.content_mode') }}</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="content_type" id="mode-text" value="text" @checked($mode === 'text')>
                            <label class="form-check-label" for="mode-text">{{ __('admin/news.mode_text') }}</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="content_type" id="mode-pdf" value="pdf" @checked($mode === 'pdf')>
                            <label class="form-check-label" for="mode-pdf">{{ __('admin/news.mode_pdf') }}</label>
                        </div>
                        <div class="form-text">{{ __('admin/news.mode_hint') }}</div>
                    </div>
                    <div class="card-body tab-content">
                        @foreach ($languages as $language)
                            @php
                                $code = $language->code;
                                $translation = $post->translations->firstWhere('locale', $code);
                            @endphp
                            <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="lang-{{ $code }}" role="tabpanel">
                                <p class="text-muted small">
                                    {{ $code === $mainLocale ? __('admin/news.language_required') : __('admin/news.language_optional') }}
                                </p>

                                <div class="mb-3">
                                    <label class="form-label" for="title-{{ $code }}">{{ __('admin/news.title') }}</label>
                                    <input type="text" id="title-{{ $code }}" name="translations[{{ $code }}][title]" maxlength="500"
                                           class="form-control @error("translations.$code.title") is-invalid @enderror"
                                           value="{{ old("translations.$code.title", $translation?->title) }}">
                                    @error("translations.$code.title")
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="slug-{{ $code }}">{{ __('admin/news.slug') }}</label>
                                    <input type="text" id="slug-{{ $code }}" name="translations[{{ $code }}][slug]" maxlength="150"
                                           class="form-control @error("translations.$code.slug") is-invalid @enderror"
                                           value="{{ old("translations.$code.slug", $translation?->slug) }}">
                                    <div class="form-text">{{ __('admin/news.slug_hint') }}</div>
                                    @error("translations.$code.slug")
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="excerpt-{{ $code }}">{{ __('admin/news.excerpt') }}</label>
                                    <textarea id="excerpt-{{ $code }}" name="translations[{{ $code }}][excerpt]" rows="3" maxlength="1000"
                                              class="form-control @error("translations.$code.excerpt") is-invalid @enderror">{{ old("translations.$code.excerpt", $translation?->excerpt) }}</textarea>
                                    <div class="form-text">{{ __('admin/news.excerpt_hint') }}</div>
                                    @error("translations.$code.excerpt")
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-0" data-content-mode="text">
                                    <label class="form-label" for="content-{{ $code }}">{{ __('admin/news.content') }}</label>
                                    <div class="form-text mb-1">{{ __('admin/news.gallery_note') }}</div>
                                    <textarea id="content-{{ $code }}" name="translations[{{ $code }}][content]" rows="12"
                                              class="form-control rich-editor" data-upload-feature="news">{{ old("translations.$code.content", $translation?->content) }}</textarea>
                                    @error("translations.$code.content")
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- The saved PDF: always visible, so it can be removed even when the article is written text --}}
                                @if ($translation?->pdf_path)
                                    <div class="mt-3 border rounded bg-body-tertiary p-2 small">
                                        <i class="bi bi-file-earmark-pdf text-danger me-1"></i><a href="{{ web_file_url($translation->pdf_path) }}" target="_blank" rel="noopener">{{ __('admin/news.pdf_current') }}</a>
                                        <span class="form-check d-inline-block ms-3">
                                            <input class="form-check-input" type="checkbox" name="translations[{{ $code }}][remove_pdf]" value="1" id="remove-pdf-{{ $code }}">
                                            <label class="form-check-label" for="remove-pdf-{{ $code }}">{{ __('admin/news.pdf_remove') }}</label>
                                        </span>
                                        <div class="text-muted mt-1" data-content-mode="text">{{ __('admin/news.pdf_kept_note') }}</div>
                                    </div>
                                @endif

                                <div class="mb-0 mt-3 d-none" data-content-mode="pdf">
                                    <label class="form-label" for="pdf-{{ $code }}">{{ __('admin/news.pdf_file') }}</label>
                                    <input type="file" id="pdf-{{ $code }}" name="translations[{{ $code }}][pdf]" accept="application/pdf"
                                           class="form-control @error("translations.$code.pdf") is-invalid @enderror">
                                    <div class="form-text">{{ __('admin/news.pdf_hint', ['size' => (int) (config('home_content.max_news_pdf_kb') / 1024)]) }}</div>
                                    @error("translations.$code.pdf")
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            {{-- Right: publishing options and images --}}
            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header">{{ __('admin/news.section_details') }}</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="category_id">{{ __('admin/news.col_category') }}</label>
                            <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                                <option value="">{{ __('admin/news.no_category') }}</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected((int) old('category_id', $post->category_id) === $category->id)>{{ $category->nameFor($mainLocale) }}</option>
                                @endforeach
                            </select>
                            @error('category_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <span class="form-label d-block">{{ __('admin/news.col_status') }}</span>
                            <span class="badge fs-6 text-bg-{{ ['draft' => 'secondary', 'pending' => 'warning', 'published' => 'success'][$post->status ?? 'draft'] }}">{{ __('admin/news.status_'.($post->status ?? 'draft')) }}</span>
                            <div class="form-text">{{ __($canApprove ? 'admin/news.status_hint_approver' : 'admin/news.status_hint') }}</div>
                            @error('action')
                                <div class="text-danger small">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-0">
                            <label class="form-label" for="published_at">{{ __('admin/news.published_at') }}</label>
                            <input type="datetime-local" id="published_at" name="published_at"
                                   class="form-control @error('published_at') is-invalid @enderror"
                                   value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}">
                            <div class="form-text">{{ __('admin/news.published_at_hint') }}</div>
                            @error('published_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header">{{ __('admin/news.section_images') }}</div>
                    <div class="card-body">
                        {{-- Cover --}}
                        <div class="mb-3">
                            <label class="form-label" for="cover">{{ __('admin/news.cover') }}</label>
                            @if ($post->cover_image)
                                <div class="mb-2">
                                    <img src="{{ $post->cover_url }}" alt="" class="img-thumbnail" style="max-height: 140px;">
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" name="remove_cover" value="1" id="remove_cover">
                                        <label class="form-check-label" for="remove_cover">{{ __('admin/news.remove_cover') }}</label>
                                    </div>
                                </div>
                            @endif
                            <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp"
                                   class="form-control @error('cover') is-invalid @enderror">
                            <div class="form-text">{{ __('admin/news.cover_hint') }}</div>
                            @error('cover')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Event photos (gallery under the article) --}}
                <div class="card mb-3">
                    <div class="card-header">{{ __('admin/news.section_gallery') }}</div>
                    <div class="card-body">
                        @if ($post->exists && $post->images->isNotEmpty())
                            <div class="row g-2 mb-3">
                                @foreach ($post->images as $image)
                                    <div class="col-4">
                                        <img src="{{ $image->url }}" alt="" class="img-thumbnail w-100" style="height: 90px; object-fit: cover;">
                                        <div class="form-check mt-1">
                                            <input class="form-check-input" type="checkbox" name="remove_images[]" value="{{ $image->id }}" id="remove_image_{{ $image->id }}">
                                            <label class="form-check-label small" for="remove_image_{{ $image->id }}">{{ __('admin/news.remove_image') }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <label class="form-label" for="gallery">{{ __('admin/news.gallery_add') }}</label>
                        <input type="file" id="gallery" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp"
                               class="form-control @error('gallery') is-invalid @enderror @error('gallery.*') is-invalid @enderror">
                        <div class="form-text">{{ __('admin/news.gallery_hint') }}</div>
                        @error('gallery')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @error('gallery.*')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Actions: the button pressed sets the status --}}
        @php $isPublished = $post->status === 'published'; @endphp
        <div class="d-flex flex-wrap gap-2 mt-1">
            @if ($canApprove)
                <button type="submit" name="action" value="publish" class="btn btn-success">
                    <i class="bi bi-check2-circle me-1"></i> {{ __($isPublished ? 'admin/news.action_save_published' : ($post->isPending() ? 'admin/news.action_approve_publish' : 'admin/news.action_publish')) }}
                </button>
                <button type="submit" name="action" value="draft" class="btn btn-outline-primary">
                    <i class="bi bi-save me-1"></i> {{ __($isPublished ? 'admin/news.action_unpublish' : 'admin/news.action_draft') }}
                </button>
            @else
                <button type="submit" name="action" value="submit" class="btn btn-primary">
                    <i class="bi bi-send me-1"></i> {{ __($isPublished ? 'admin/news.action_submit_change' : 'admin/news.action_submit') }}
                </button>
                @unless ($isPublished)
                    <button type="submit" name="action" value="draft" class="btn btn-outline-primary">
                        <i class="bi bi-save me-1"></i> {{ __('admin/news.action_draft') }}
                    </button>
                @endunless
            @endif
            @if ($post->exists)
                <a href="{{ route('admin.news.preview', $post) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                    <i class="bi bi-eye me-1"></i> {{ __('admin/news.preview') }}
                </a>
            @endif
            <a href="{{ route('admin.news.index') }}" class="btn btn-outline-secondary">{{ __('admin/common.back') }}</a>
        </div>
        <div class="form-text mt-2">{{ __('admin/news.preview_hint') }}</div>
    </form>

@endsection