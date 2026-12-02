@extends('admin.layouts.mainlayout')

@php $pageTitle = __('admin/menuleft.audit_sub.audit_log'); @endphp

@section('title', $pageTitle)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">{{ __('admin/menuleft.home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.audit.index') }}">{{ $pageTitle }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">#{{ $log->id }}</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">{{ __('admin/audit.col_time') }}</dt>
                <dd class="col-sm-9">{{ $log->created_at->copy()->setTimezone($zone)->format('d/m/Y H:i:s') }}</dd>
                <dt class="col-sm-3">{{ __('admin/audit.col_user') }}</dt>
                <dd class="col-sm-9">{{ $log->user_name ?? '-' }}</dd>
                <dt class="col-sm-3">{{ __('admin/audit.col_action') }}</dt>
                <dd class="col-sm-9">{{ __("admin/audit.action_{$log->action}") }}</dd>
                <dt class="col-sm-3">{{ __('admin/audit.col_menu') }}</dt>
                <dd class="col-sm-9">{{ $log->menu ? __("admin/audit.menu_{$log->menu}") : '-' }}</dd>
                <dt class="col-sm-3">{{ __('admin/audit.col_subject') }}</dt>
                <dd class="col-sm-9">{{ $log->subject_label ?? '-' }} @if ($log->subject_type)<span class="text-muted small">({{ $log->subject_type }} #{{ $log->subject_id }})</span>@endif</dd>
                <dt class="col-sm-3">{{ __('admin/audit.col_ip') }}</dt>
                <dd class="col-sm-9">{{ $log->ip ?? '-' }}</dd>
            </dl>

            @if ($log->changes)
                <h6 class="mt-4">{{ __('admin/audit.changes') }}</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead>
                            <tr><th style="width: 30%;">{{ __('admin/audit.field') }}</th><th>{{ __('admin/audit.old_value') }}</th><th>{{ __('admin/audit.new_value') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($log->changes as $field => $change)
                                <tr>
                                    <td><code>{{ $field }}</code></td>
                                    @if (is_array($change))
                                        <td>{{ $change[0] === null || $change[0] === '' ? '-' : $change[0] }}</td>
                                        <td>{{ $change[1] === null || $change[1] === '' ? '-' : $change[1] }}</td>
                                    @else
                                        <td colspan="2" class="text-muted">{{ __('admin/audit.changed_only') }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        <div class="card-footer">
            <a href="{{ route('admin.audit.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> {{ __('admin/common.back') }}</a>
        </div>
    </div>
@endsection
