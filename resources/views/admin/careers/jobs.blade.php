@extends('admin.layouts.mainlayout')

@php
    $pageTitle = __('admin/menuleft.work_us_sub.career_jobs');
    $locale = app()->getLocale();
@endphp

@section('title', $pageTitle)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">{{ __('admin/menuleft.home') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
@endsection

@section('content')
    @include('admin.layouts.partials.alerts')

    {{-- Excel report of how many times visitors opened the documents --}}
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.careers.report') }}" class="row g-2 align-items-end">
                <div class="col-lg-4">
                    <div class="fw-semibold"><i class="bi bi-file-earmark-excel text-success me-1"></i> {{ __('admin/careers.report_title') }}</div>
                    <div class="text-muted small">{{ __('admin/careers.report_hint') }}</div>
                </div>
                <div class="col-6 col-lg-3">
                    <label class="form-label small mb-0" for="report-from">{{ __('admin/careers.report_from') }}</label>
                    <input type="date" id="report-from" name="from" class="form-control">
                </div>
                <div class="col-6 col-lg-3">
                    <label class="form-label small mb-0" for="report-to">{{ __('admin/careers.report_to') }}</label>
                    <input type="date" id="report-to" name="to" class="form-control">
                </div>
                <div class="col-lg-2 d-grid">
                    <button type="submit" class="btn btn-success"><i class="bi bi-download me-1"></i> {{ __('admin/careers.report_button') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            {{-- Toolbar: add + filters, laid out like the procurement lists --}}
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <a href="{{ route('admin.careers.jobs.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> {{ __('admin/careers.add_job') }}</a>
                <form method="GET" action="{{ route('admin.careers.jobs.index') }}" class="d-flex flex-wrap gap-2">
                    <input type="text" name="q" value="{{ request('q') }}" maxlength="100" class="form-control" style="width: 240px;" placeholder="{{ __('admin/careers.search_placeholder') }}">
                    <select name="year" class="form-select" style="width: 120px;">
                        <option value="">{{ __('admin/careers.all_years') }}</option>
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected((int) request('year') === (int) $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                    <select name="category" class="form-select" style="width: 170px;">
                        <option value="">{{ __('admin/careers.all_categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->labelFor($locale) }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="form-select" style="width: 190px;">
                        <option value="">{{ __('admin/careers.all_status') }}</option>
                        @foreach (['open' => 'status_open', 'upcoming' => 'status_upcoming', 'closed' => 'status_closed', 'assessment' => 'stage_assessment', 'results' => 'stage_results'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ __("admin/careers.{$label}") }}</option>
                        @endforeach
                    </select>
                    <select name="display" class="form-select" style="width: 150px;">
                        <option value="">{{ __('admin/careers.all_display') }}</option>
                        <option value="shown" @selected(request('display') === 'shown')>{{ __('admin/careers.display_shown') }}</option>
                        <option value="hidden" @selected(request('display') === 'hidden')>{{ __('admin/careers.display_hidden') }}</option>
                    </select>
                    <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> {{ __('admin/common.search') }}</button>
                    @if (request()->hasAny(['q', 'year', 'category', 'status', 'display']))
                        <a href="{{ route('admin.careers.jobs.index') }}" class="btn btn-outline-secondary">{{ __('admin/common.reset') }}</a>
                    @endif
                </form>
            </div>

            <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('admin/careers.col_position') }}</th>
                        <th>{{ __('admin/careers.col_category') }}</th>
                        <th>{{ __('admin/careers.col_dates') }}</th>
                        <th style="width: 190px;">{{ __('admin/careers.col_status') }}</th>
                        <th style="width: 110px;">{{ __('admin/careers.col_documents') }}</th>
                        <th style="width: 130px;">{{ __('admin/careers.col_downloads') }}</th>
                        <th style="width: 120px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jobs as $job)
                        @php
                            $status = $job->status();
                            $statusLabel = match ($status) {
                                'assessment' => __('admin/careers.stage_assessment'),
                                'results' => __('admin/careers.stage_results'),
                                default => __("admin/careers.status_{$status}"),
                            };
                            $badge = ['open' => 'text-bg-success', 'upcoming' => 'text-bg-info', 'assessment' => 'text-bg-primary', 'results' => 'text-bg-warning', 'closed' => 'text-bg-secondary'][$status];
                        @endphp
                        <tr>
                            <td>
                                {{ $job->translationFor($locale, $defaultLocale)?->title }}
                                @unless ($job->is_published)
                                    <span class="badge text-bg-light border ms-1">{{ __('admin/common.inactive') }}</span>
                                @endunless
                            </td>
                            <td>{{ $job->category?->labelFor($locale) }}</td>
                            <td class="small text-nowrap">{{ $job->start_on->format('d/m/Y') }} - {{ $job->deadline_on->format('d/m/Y') }}</td>
                            <td><span class="badge {{ $badge }}">{{ $statusLabel }}</span></td>
                            <td>{{ $job->documents_count }}</td>
                            <td>{{ number_format($job->downloads_count) }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.careers.jobs.edit', $job) }}" class="btn btn-sm btn-warning" title="{{ __('admin/common.edit') }}"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('admin.careers.jobs.destroy', $job) }}" class="d-inline" data-confirm="{{ __('admin/common.confirm_delete_message') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" title="{{ __('admin/common.delete') }}"><i class="bi bi-trash"></i></button>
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
    </div>
@endsection
