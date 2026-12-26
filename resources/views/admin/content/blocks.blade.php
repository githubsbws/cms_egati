@extends('admin.layouts.mainlayout')

@use('App\Helpers\HomeContent')
@use('Illuminate\Support\Facades\Lang')
@php
    $pageTitle = __('admin/menuleft.'.$menuGroup.'.'.$menuKey);
    $multiple = count($blocks) > 1;
@endphp

@section('title', $pageTitle)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">{{ __('admin/menuleft.home') }}</a></li>
    <li class="breadcrumb-item">{{ __('admin/menuleft.'.$menuGroup.'.'.['content_sub' => 'content', 'about_sub' => 'about_us', 'contact_sub' => 'contact_us', 'set_sub' => 'settings'][$menuGroup]) }}</li>
    <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
@endsection

@section('content')
    @include('admin.layouts.partials.alerts')

    @if (Lang::has("admin/home_content.note_{$section}"))
        <div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i> {{ __("admin/home_content.note_{$section}") }}</div>
    @endif

    <form method="POST" action="{{ route($routeName.'.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        @foreach ($blocks as $code => $definition)
            @php
                $block = $saved->get($code);
                $index = $loop->iteration;
                // A switch that sits next to its heading ('toggle' on a text field) is not listed in the side column
                $inlineToggles = collect($definition['texts'] ?? [])->pluck('toggle')->filter()->all();
                $hasSide = isset($definition['video']) || isset($definition['poster']) || collect($definition['plain'] ?? [])->except($inlineToggles)->contains(fn ($meta) => ($meta['admin'] ?? true) !== false);
                // A block with only a switch (no texts, no files) shows no language tabs
                $hasTexts = ! empty($definition['files']) || collect($definition['texts'] ?? [])->contains(fn ($meta) => ($meta['admin'] ?? true) !== false);
            @endphp
            <div class="card mb-3">
                @if ($multiple)
                    <div class="card-header"><strong>{{ Lang::has("admin/home_content.blocks.{$code}") ? __("admin/home_content.blocks.{$code}") : __('admin/home_content.slide', ['n' => $index]) }}</strong></div>
                @endif
                <div class="card-body">
                    <div class="row g-4">
                        {{-- Text per language --}}
                        @if ($hasTexts)
                        <div class="{{ $hasSide ? 'col-lg-7' : 'col-12' }}">
                            <ul class="nav nav-tabs" role="tablist">
                                @foreach ($languages as $language)
                                    @php
                                        $tabHasError = collect($errors->keys())->contains(fn ($key) => str_starts_with($key, "blocks.{$code}.texts.{$language->code}."));
                                    @endphp
                                    <li class="nav-item" role="presentation">
                                        <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }} {{ $tabHasError ? 'text-danger' : '' }}" data-bs-toggle="tab" data-bs-target="#text-{{ $code }}-{{ $language->code }}" role="tab">{{ $language->native_name }}</button>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="tab-content border border-top-0 rounded-bottom p-3">
                                @foreach ($languages as $language)
                                    @php
                                        $locale = $language->code;
                                        $savedFields = $block?->texts->firstWhere('locale', $locale)?->fields ?? [];
                                    @endphp
                                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="text-{{ $code }}-{{ $locale }}" role="tabpanel">
                                        <p class="text-muted small">{{ __('admin/home_content.text_hint') }}</p>
                                        @foreach (collect($definition['texts'])->filter(fn ($meta) => ($meta['admin'] ?? true) !== false) as $field => $meta)
                                            @php
                                                $name = "blocks.{$code}.texts.{$locale}.{$field}";
                                                $value = old($name, HomeContent::saved($code, $field, $locale) ?: HomeContent::defaultPlain($code, $field, $locale));
                                                $inputName = "blocks[{$code}][texts][{$locale}][{$field}]";
                                                // Nothing saved yet for this language: the box shows the website's default text
                                                $isDefault = old($name) === null && $value !== '' && HomeContent::saved($code, $field, $locale) === '';
                                                // What the website uses when this field is empty, shown in grey
                                                $placeholder = match (true) {
                                                    isset($meta['placeholder_key']) => trim(\App\Helpers\WebTranslator::get($meta['placeholder_key'], $locale).(($meta['placeholder_site'] ?? false) ? ' | '.HomeContent::text('seo', 'site_name', $locale) : '')),
                                                    isset($meta['placeholder_from']) => HomeContent::text($meta['placeholder_from'][0], $meta['placeholder_from'][1], $locale),
                                                    default => HomeContent::defaultPlain($code, $field, $locale),
                                                };
                                            @endphp
                                            <div class="mb-3">
                                                <label class="form-label" for="{{ $code }}-{{ $locale }}-{{ $field }}">{{ __("admin/home_content.fields.{$field}") }}
                                                    @if ($isDefault)
                                                        <span class="badge text-bg-secondary fw-normal ms-1" title="{{ __('admin/home_content.using_default_hint') }}">{{ __('admin/home_content.using_default') }}</span>
                                                    @endif
                                                </label>
                                                @if (isset($meta['toggle']))
                                                    {{-- A show / hide switch right after the heading it belongs to. It is one setting for all languages, so the copies in the other
                                                         language tabs follow it (data-sync-switch) and the hidden 0 is sent when it is off --}}
                                                    @php
                                                        $toggleField = $meta['toggle'];
                                                        $toggleId = "{$code}-{$locale}-toggle-{$toggleField}";
                                                        $toggleValue = old("blocks.{$code}.plain.{$toggleField}", $block?->plain[$toggleField] ?? $definition['plain'][$toggleField]['default']);
                                                    @endphp
                                                    <input type="hidden" name="blocks[{{ $code }}][plain][{{ $toggleField }}]" value="0">
                                                    <span class="form-check form-switch d-inline-block ms-2 mb-2 align-middle">
                                                        <input class="form-check-input" type="checkbox" role="switch" id="{{ $toggleId }}" name="blocks[{{ $code }}][plain][{{ $toggleField }}]" value="1" data-sync-switch="{{ $code }}-{{ $toggleField }}" @checked((string) $toggleValue !== '0')>
                                                        <label class="form-check-label small text-muted" for="{{ $toggleId }}">{{ __('admin/home_content.toggle_section') }}</label>
                                                    </span>
                                                @endif
                                                @if ($meta['type'] === 'rich' || ($meta['long'] ?? false))
                                                    <textarea id="{{ $code }}-{{ $locale }}-{{ $field }}" name="{{ $inputName }}" placeholder="{{ $placeholder }}" rows="{{ $meta['rows'] ?? (($meta['long'] ?? false) ? 4 : 2) }}" maxlength="{{ $meta['max'] ?? (($meta['long'] ?? false) ? 2000 : 255) }}"
                                                              class="form-control @error($name) is-invalid @enderror">{{ $value }}</textarea>
                                                    @if ($meta['accent'] ?? false)
                                                        <div class="form-text">{{ __('admin/home_content.accent_hint') }}</div>
                                                    @endif
                                                @else
                                                    <input type="text" id="{{ $code }}-{{ $locale }}-{{ $field }}" name="{{ $inputName }}" placeholder="{{ $placeholder }}" maxlength="{{ $meta['max'] ?? 255 }}" value="{{ $value }}"
                                                           class="form-control @error($name) is-invalid @enderror">
                                                @endif
                                                @error($name)
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        @endforeach
                                        @foreach ($definition['files'] ?? [] as $field => $meta)
                                            @php
                                                $fileName = "blocks.{$code}.files.{$locale}.{$field}";
                                                $savedFile = $savedFields[$field] ?? null;
                                            @endphp
                                            <div class="mb-3">
                                                <label class="form-label" for="{{ $code }}-{{ $locale }}-{{ $field }}-file">{{ __("admin/home_content.fields.{$field}") }}</label>
                                                @if ($savedFile)
                                                    <div class="mb-2 small">
                                                        <i class="bi bi-file-earmark-pdf text-danger me-1"></i><a href="{{ web_file_url($savedFile) }}" target="_blank" rel="noopener">{{ __('admin/home_content.file_current') }}</a>
                                                        <span class="form-check d-inline-block ms-3">
                                                            <input class="form-check-input" type="checkbox" name="blocks[{{ $code }}][remove_files][{{ $locale }}][{{ $field }}]" value="1" id="{{ $code }}-{{ $locale }}-{{ $field }}-remove">
                                                            <label class="form-check-label" for="{{ $code }}-{{ $locale }}-{{ $field }}-remove">{{ __('admin/home_content.remove_file') }}</label>
                                                        </span>
                                                    </div>
                                                @endif
                                                <input type="file" id="{{ $code }}-{{ $locale }}-{{ $field }}-file" name="blocks[{{ $code }}][files][{{ $locale }}][{{ $field }}]" accept="application/pdf"
                                                       class="form-control @error($fileName) is-invalid @enderror">
                                                <div class="form-text">{{ __('admin/home_content.file_hint', ['size' => (int) (config('home_content.max_pdf_kb') / 1024)]) }}</div>
                                                @error($fileName)
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        {{-- Files and links --}}
                        @if ($hasSide)
                        <div class="{{ $hasTexts ? 'col-lg-5' : 'col-12' }}">
                            @foreach (collect(['video', 'poster'])->filter(fn ($kind) => isset($definition[$kind])) as $kind)
                                @php $hasSaved = HomeContent::hasSavedMedia($code, $kind); @endphp
                                <div class="mb-3">
                                    <label class="form-label" for="{{ $code }}-{{ $kind }}">{{ __("admin/home_content.{$kind}") }}</label>
                                    <div class="mb-2">
                                        @if ($kind === 'video')
                                            <video src="{{ HomeContent::video($code) }}" poster="{{ HomeContent::poster($code) }}" controls preload="none" class="w-100 rounded border" style="max-height: 180px;"></video>
                                        @else
                                            <img src="{{ HomeContent::poster($code) }}" alt="" class="img-thumbnail" style="max-height: 140px;">
                                        @endif
                                        <div class="small {{ $hasSaved ? 'text-success' : 'text-muted' }}">{{ $hasSaved ? __('admin/home_content.media_custom') : __('admin/home_content.media_default') }}</div>
                                    </div>
                                    <input type="file" id="{{ $code }}-{{ $kind }}" name="blocks[{{ $code }}][{{ $kind }}]"
                                           accept="{{ $kind === 'video' ? 'video/mp4,video/webm' : 'image/png,image/jpeg,image/webp' }}"
                                           class="form-control @error("blocks.{$code}.{$kind}") is-invalid @enderror">
                                    <div class="form-text">{{ __("admin/home_content.{$kind}_hint", ['size' => (int) (config($kind === 'video' ? 'home_content.max_video_kb' : 'home_content.max_image_kb') / 1024)]) }}</div>
                                    @error("blocks.{$code}.{$kind}")
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endforeach

                            @foreach (collect($definition['plain'] ?? [])->except($inlineToggles)->filter(fn ($meta) => ($meta['admin'] ?? true) !== false) as $field => $meta)
                                @php
                                    $name = "blocks.{$code}.plain.{$field}";
                                    $value = old($name, $block?->plain[$field] ?? $meta['default']);
                                @endphp
                                <div class="mb-3">
                                    <label class="form-label" for="{{ $code }}-plain-{{ $field }}">{{ __("admin/home_content.fields.{$field}") }}</label>
                                    @if ($meta['type'] === 'toggle')
                                        {{-- A switch: the hidden 0 is sent when it is off, the checkbox sends 1 when it is on --}}
                                        <input type="hidden" name="blocks[{{ $code }}][plain][{{ $field }}]" value="0">
                                        <div class="form-check form-switch switch-state">
                                            <input class="form-check-input @error($name) is-invalid @enderror" type="checkbox" role="switch" id="{{ $code }}-plain-{{ $field }}" name="blocks[{{ $code }}][plain][{{ $field }}]" value="1" @checked((string) $value !== '0')>
                                            <label class="form-check-label" for="{{ $code }}-plain-{{ $field }}">
                                                <span class="switch-on">{{ Lang::has("admin/home_content.toggle_on_{$field}") ? __("admin/home_content.toggle_on_{$field}") : __('admin/home_content.toggle_on') }}</span>
                                                <span class="switch-off">{{ Lang::has("admin/home_content.toggle_off_{$field}") ? __("admin/home_content.toggle_off_{$field}") : __('admin/home_content.toggle_off') }}</span>
                                            </label>
                                        </div>
                                    @else
                                        <input type="text" id="{{ $code }}-plain-{{ $field }}" name="blocks[{{ $code }}][plain][{{ $field }}]" maxlength="500" value="{{ $value }}"
                                               class="form-control @error($name) is-invalid @enderror">
                                        <div class="form-text">{{ match ($meta['type']) { 'duration' => __('admin/home_content.duration_hint'), 'phone' => __('admin/home_content.phone_hint'), 'email' => __('admin/home_content.email_hint'), default => __('admin/home_content.link_hint') } }}</div>
                                    @endif
                                    @error($name)
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach

        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> {{ __('admin/common.save') }}</button>
    </form>
@endsection
