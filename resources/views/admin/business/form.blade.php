@extends('admin.layouts.mainlayout')

@php
    $editing = $business->exists;
    $pageTitle = $editing ? __('admin/business.edit') : __('admin/business.add');
    $listTitle = __('admin/menuleft.business_sub.business');
@endphp

@section('title', $pageTitle)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">{{ __('admin/menuleft.home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.business.index') }}">{{ $listTitle }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
@endsection

@section('content')
    @include('admin.layouts.partials.alerts')

    <form method="POST" action="{{ $editing ? route('admin.business.update', $business) : route('admin.business.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="row g-3">
            {{-- Text per language --}}
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs" role="tablist">
                            @foreach ($languages as $language)
                                <li class="nav-item" role="presentation">
                                    <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }} {{ collect($errors->keys())->contains(fn ($key) => str_starts_with($key, "translations.{$language->code}.")) ? 'text-danger' : '' }}" data-bs-toggle="tab" data-bs-target="#lang-{{ $language->code }}" role="tab">
                                        {{ $language->native_name }}@if ($language->code === $defaultLocale) <span class="text-danger">*</span>@endif
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="card-body tab-content">
                        @foreach ($languages as $language)
                            @php
                                $code = $language->code;
                                $text = $business->translation($code);
                                $facts = old("translations.{$code}.facts", $text?->facts ?? []);
                            @endphp
                            <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="lang-{{ $code }}" role="tabpanel">
                                @foreach (['name' => 255, 'country' => 255, 'type' => 255, 'unit' => 255] as $field => $max)
                                    <div class="mb-3">
                                        <label class="form-label" for="{{ $field }}-{{ $code }}">{{ __("admin/business.field_{$field}") }}</label>
                                        <input type="text" id="{{ $field }}-{{ $code }}" name="translations[{{ $code }}][{{ $field }}]" maxlength="{{ $max }}"
                                               class="form-control @error("translations.$code.$field") is-invalid @enderror"
                                               value="{{ old("translations.$code.$field", $text?->{$field}) }}">
                                        @error("translations.$code.$field")
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @endforeach
                                <div class="mb-3">
                                    <label class="form-label" for="copy-{{ $code }}">{{ __('admin/business.field_copy') }}</label>
                                    <textarea id="copy-{{ $code }}" name="translations[{{ $code }}][copy]" rows="5" maxlength="3000"
                                              class="form-control @error("translations.$code.copy") is-invalid @enderror">{{ old("translations.$code.copy", $text?->copy) }}</textarea>
                                    @error("translations.$code.copy")
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <label class="form-label">{{ __('admin/business.facts') }}</label>
                                <div class="form-text mb-2">{{ __('admin/business.facts_hint', ['max' => $maxFacts]) }}</div>
                                @for ($i = 0; $i < $maxFacts; $i++)
                                    <div class="row g-2 mb-2">
                                        <div class="col-5">
                                            <input type="text" name="translations[{{ $code }}][facts][{{ $i }}][label]" maxlength="120" placeholder="{{ __('admin/business.fact_label') }}"
                                                   class="form-control @error("translations.$code.facts.$i.label") is-invalid @enderror" value="{{ $facts[$i]['label'] ?? '' }}">
                                        </div>
                                        <div class="col-7">
                                            <input type="text" name="translations[{{ $code }}][facts][{{ $i }}][value]" maxlength="255" placeholder="{{ __('admin/business.fact_value') }}"
                                                   class="form-control @error("translations.$code.facts.$i.value") is-invalid @enderror" value="{{ $facts[$i]['value'] ?? '' }}">
                                        </div>
                                    </div>
                                @endfor
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Settings --}}
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="slug">{{ __('admin/business.slug') }}</label>
                            <input type="text" id="slug" name="slug" maxlength="60" @readonly($editing) @disabled($editing)
                                   class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $business->slug) }}">
                            <div class="form-text">{{ $editing ? __('admin/business.slug_locked') : __('admin/business.slug_hint') }}</div>
                            @error('slug')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="theme">{{ __('admin/business.theme') }}</label>
                            <select id="theme" name="theme" class="form-select @error('theme') is-invalid @enderror">
                                @foreach (\App\Models\Business::THEMES as $theme)
                                    <option value="{{ $theme }}" @selected(old('theme', $business->theme) === $theme)>{{ __("admin/business.theme_{$theme}") }}</option>
                                @endforeach
                            </select>
                            @error('theme')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @foreach (['code' => 3, 'short' => 60, 'value' => 20] as $field => $max)
                            <div class="mb-3">
                                <label class="form-label" for="{{ $field }}">{{ __("admin/business.{$field}") }}</label>
                                <input type="text" id="{{ $field }}" name="{{ $field }}" maxlength="{{ $max }}" class="form-control @error($field) is-invalid @enderror" value="{{ old($field, $business->{$field}) }}">
                                <div class="form-text">{{ __("admin/business.{$field}_hint") }}</div>
                                @error($field)
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach

                        <div class="mb-3">
                            <label class="form-label" for="source_url">{{ __('admin/business.source_url') }}</label>
                            <input type="url" id="source_url" name="source_url" maxlength="500" placeholder="https://" class="form-control @error('source_url') is-invalid @enderror" value="{{ old('source_url', $business->source_url) }}">
                            @error('source_url')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="image">{{ __('admin/business.image') }}</label>
                            @if ($business->image_url)
                                <div class="mb-2"><img src="{{ $business->image_url }}" alt="" class="img-thumbnail" style="max-height: 120px;"></div>
                            @endif
                            <input type="file" id="image" name="image" accept="image/png,image/jpeg,image/webp" class="form-control @error('image') is-invalid @enderror">
                            <div class="form-text">{{ __('admin/business.image_hint', ['size' => (int) (config('home_content.max_image_kb') / 1024)]) }}</div>
                            @error('image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $editing ? $business->is_active : true))>
                            <label class="form-check-label" for="is_active">{{ __('admin/business.active') }}</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> {{ __('admin/common.save') }}</button>
            <a href="{{ route('admin.business.index') }}" class="btn btn-outline-secondary">{{ __('admin/common.back') }}</a>
        </div>
    </form>
@endsection
