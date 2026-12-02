@extends('admin.layouts.mainlayout')

@php
    $pageTitle = __('admin/menuleft.set_sub.event_banner');
    $status = $banner->exists ? $banner->status() : 'none';
    $badge = ['none' => 'text-bg-secondary', 'upcoming' => 'text-bg-info', 'showing' => 'text-bg-success', 'ended' => 'text-bg-warning'][$status];
@endphp

@section('title', $pageTitle)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">{{ __('admin/menuleft.home') }}</a></li>
    <li class="breadcrumb-item">{{ __('admin/menuleft.set_sub.settings') }}</li>
    <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
@endsection

@section('content')
    @include('admin.layouts.partials.alerts')

    <form method="POST" action="{{ route('admin.settings.event_banner.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>{{ $pageTitle }}</strong>
                <span class="badge {{ $badge }}">{{ __("admin/event_banner.status_{$status}") }}</span>
            </div>
            <div class="card-body">
                <p class="text-muted small">{{ __('admin/event_banner.intro') }}</p>

                <div class="row g-4">
                    <div class="col-lg-6">
                        <label class="form-label" for="image">{{ __('admin/event_banner.image') }}</label>
                        @if ($banner->image_url)
                            <div class="mb-2"><img src="{{ $banner->image_url }}" alt="" class="img-thumbnail" style="max-height: 220px;"></div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove_image">
                                <label class="form-check-label" for="remove_image">{{ __('admin/event_banner.remove_image') }}</label>
                            </div>
                        @endif
                        <input type="file" id="image" name="image" accept="image/png,image/jpeg,image/webp" class="form-control @error('image') is-invalid @enderror">
                        <div class="form-text">{{ __('admin/event_banner.image_hint', ['size' => (int) (config('home_content.max_image_kb') / 1024)]) }}</div>
                        @error('image')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-lg-6">
                        <div class="mb-3">
                            <label class="form-label" for="show_from">{{ __('admin/event_banner.show_from') }}</label>
                            <input type="datetime-local" id="show_from" name="show_from" class="form-control @error('show_from') is-invalid @enderror" value="{{ old('show_from', \App\Models\EventBanner::toInput($banner->show_from)) }}">
                            <div class="form-text">{{ __('admin/event_banner.show_from_hint') }}</div>
                            @error('show_from')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="show_until">{{ __('admin/event_banner.show_until') }}</label>
                            <input type="datetime-local" id="show_until" name="show_until" class="form-control @error('show_until') is-invalid @enderror" value="{{ old('show_until', \App\Models\EventBanner::toInput($banner->show_until)) }}">
                            <div class="form-text">{{ __('admin/event_banner.show_until_hint') }}</div>
                            @error('show_until')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        <p class="text-muted small mb-0"><i class="bi bi-clock me-1"></i>{{ __('admin/event_banner.timezone_note') }}</p>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> {{ __('admin/common.save') }}</button>
            </div>
        </div>
    </form>
@endsection
