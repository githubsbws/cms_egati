@extends('admin.layouts.mainlayout')

@php $pageTitle = __('admin/menuleft.business_sub.business'); @endphp

@section('title', $pageTitle)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">{{ __('admin/menuleft.home') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
@endsection

@section('content')
    @include('admin.layouts.partials.alerts')

    <div class="d-flex justify-content-start mb-3">
        <a href="{{ route('admin.business.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> {{ __('admin/business.add') }}</a>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 110px;">{{ __('admin/business.col_order') }}</th>
                        <th style="width: 100px;">{{ __('admin/business.col_image') }}</th>
                        <th>{{ __('admin/business.col_name') }}</th>
                        <th>{{ __('admin/business.col_country') }}</th>
                        <th style="width: 130px;">{{ __('admin/business.col_theme') }}</th>
                        <th style="width: 110px;"></th>
                        <th style="width: 260px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($businesses as $business)
                        @php $text = $business->translationFor(app()->getLocale(), $defaultLocale); @endphp
                        <tr>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    @foreach (['up' => 'bi-arrow-up', 'down' => 'bi-arrow-down'] as $direction => $icon)
                                        <form method="POST" action="{{ route('admin.business.move', $business) }}">
                                            @csrf
                                            <input type="hidden" name="direction" value="{{ $direction }}">
                                            <button type="submit" class="btn btn-outline-secondary" title="{{ __("admin/business.move_{$direction}") }}" @disabled(($direction === 'up' && $loop->parent->first) || ($direction === 'down' && $loop->parent->last))><i class="bi {{ $icon }}"></i></button>
                                        </form>
                                    @endforeach
                                </div>
                            </td>
                            <td>@if ($business->image_url)<img src="{{ $business->image_url }}" alt="" style="max-height: 40px; max-width: 80px;">@endif</td>
                            <td>{{ $text?->name }}<div class="small text-muted">/business/{{ $business->slug }}</div></td>
                            <td>{{ $text?->country }}</td>
                            <td>{{ __("admin/business.theme_{$business->theme}") }}</td>
                            <td>
                                <span class="badge {{ $business->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $business->is_active ? __('admin/common.active') : __('admin/common.inactive') }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <form method="POST" action="{{ route('admin.business.toggle', $business) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi {{ $business->is_active ? 'bi-eye-slash' : 'bi-eye' }} me-1"></i>{{ $business->is_active ? __('admin/business.hide') : __('admin/business.show') }}
                                    </button>
                                </form>
                                <a href="{{ route('admin.business.edit', $business) }}" class="btn btn-sm btn-warning" title="{{ __('admin/common.edit') }}"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('admin.business.destroy', $business) }}" class="d-inline" onsubmit="return confirm(@js(__('admin/business.confirm_delete')));">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('admin/common.delete') }}"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">{{ __('admin/common.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
