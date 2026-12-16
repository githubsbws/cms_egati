@extends('admin.layouts.mainlayout')

@php
    $pageTitle = __('admin/menuleft.audit_sub.audit_log');
    $badges = ['login' => 'text-bg-success', 'logout' => 'text-bg-secondary', 'login_failed' => 'text-bg-danger', 'create' => 'text-bg-primary', 'update' => 'text-bg-warning', 'delete' => 'text-bg-danger', 'export' => 'text-bg-info', 'view' => 'text-bg-light border', 'reset' => 'text-bg-secondary'];
@endphp

@section('title', $pageTitle)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">{{ __('admin/menuleft.home') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-2">
                    <label class="form-label small mb-1" for="from">{{ __('admin/audit.from') }}</label>
                    <input type="date" id="from" name="from" value="{{ request('from') }}" class="form-control @error('from') is-invalid @enderror">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1" for="to">{{ __('admin/audit.to') }}</label>
                    <input type="date" id="to" name="to" value="{{ request('to') }}" class="form-control @error('to') is-invalid @enderror">
                    @error('to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1" for="user">{{ __('admin/audit.col_user') }}</label>
                    <select id="user" name="user" class="form-select">
                        <option value="">{{ __('admin/audit.all') }}</option>
                        @foreach ($users as $name)
                            <option value="{{ $name }}" @selected(request('user') === $name)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1" for="menu">{{ __('admin/audit.col_menu') }}</label>
                    <select id="menu" name="menu" class="form-select">
                        <option value="">{{ __('admin/audit.all') }}</option>
                        @foreach (\App\Models\AuditLog::MENUS as $menu)
                            <option value="{{ $menu }}" @selected(request('menu') === $menu)>{{ __("admin/audit.menu_{$menu}") }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1" for="action">{{ __('admin/audit.col_action') }}</label>
                    <select id="action" name="action" class="form-select">
                        <option value="">{{ __('admin/audit.all') }}</option>
                        @foreach (\App\Models\AuditLog::ACTIONS as $action)
                            <option value="{{ $action }}" @selected(request('action') === $action)>{{ __("admin/audit.action_{$action}") }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1" for="q">{{ __('admin/common.search') }}</label>
                    <input type="search" id="q" name="q" value="{{ request('q') }}" maxlength="100" class="form-control" placeholder="{{ __('admin/audit.search_placeholder') }}">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-search me-1"></i> {{ __('admin/common.search') }}</button>
                    <a href="{{ route('admin.audit.index') }}" class="btn btn-outline-secondary">{{ __('admin/common.reset') }}</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 160px;">{{ __('admin/audit.col_time') }}</th>
                            <th>{{ __('admin/audit.col_user') }}</th>
                            <th style="width: 120px;">{{ __('admin/audit.col_action') }}</th>
                            <th>{{ __('admin/audit.col_menu') }}</th>
                            <th>{{ __('admin/audit.col_subject') }}</th>
                            <th style="width: 130px;">{{ __('admin/audit.col_ip') }}</th>
                            <th style="width: 60px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td class="small text-nowrap">{{ $log->created_at->copy()->setTimezone($zone)->format('d/m/Y H:i:s') }}</td>
                                <td>{{ $log->user_name ?? '-' }}</td>
                                <td><span class="badge {{ $badges[$log->action] ?? 'text-bg-light border' }}">{{ __("admin/audit.action_{$log->action}") }}</span></td>
                                <td>{{ $log->menu ? __("admin/audit.menu_{$log->menu}") : '-' }}</td>
                                <td>
                                    {{ $log->subject_label ?? '-' }}
                                    @if ($log->changes)
                                        <div class="small text-muted">{{ \Illuminate\Support\Str::limit(implode(', ', array_keys($log->changes)), 80) }}</div>
                                    @endif
                                </td>
                                <td class="small">{{ $log->ip }}</td>
                                <td class="text-end"><a href="{{ route('admin.audit.show', $log) }}" class="btn btn-sm btn-outline-primary" title="{{ __('admin/audit.detail') }}"><i class="bi bi-eye"></i></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">{{ __('admin/common.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $logs->links() }}</div>
            <p class="small text-muted mt-2 mb-0"><i class="bi bi-clock me-1"></i>{{ __('admin/audit.note', ['days' => config('audit.retention_days')]) }}</p>
        </div>
    </div>
@endsection
