@extends('admin.layouts.mainlayout')

@php
    $pageTitle = __('admin/menuleft.document_sub.document_agency');
    $route = fn (string $name, $param = null) => route("admin.documents.agencies.{$name}", $param);
@endphp

@section('title', $pageTitle)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">{{ __('admin/menuleft.home') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
@endsection

@section('content')
    @include('admin.layouts.partials.alerts')

    <div class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <p class="text-muted mb-0">{{ __('admin/documents.agency_intro') }}</p>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                    <i class="bi bi-plus-lg me-1"></i> {{ __('admin/documents.add_agency') }}
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 80px;">{{ __('admin/common.no') }}</th>
                            <th>{{ __('admin/documents.field_agency') }}</th>
                            <th style="width: 200px;">{{ __('admin/documents.agency_kind') }}</th>
                            <th style="width: 150px;">{{ __('admin/documents.col_used') }}</th>
                            <th style="width: 130px;">{{ __('admin/common.manage') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $item->name }}</td>
                                <td>{{ __($item->is_international ? 'admin/documents.kind_international' : 'admin/documents.kind_domestic') }}</td>
                                <td>{{ $item->documents_count }} {{ __('admin/documents.documents') }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editItemModal{{ $item->id }}" title="{{ __('admin/common.edit') }}"><i class="bi bi-pencil"></i></button>
                                        @if ($item->documents_count === 0)
                                            <form method="POST" action="{{ $route('destroy', $item) }}" data-confirm="{{ __('admin/common.confirm_delete_message') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="{{ __('admin/common.delete') }}"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">{{ __('admin/common.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Add --}}
    <div class="modal fade" id="addItemModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ $route('store') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('admin/documents.add_agency') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label" for="new-name">{{ __('admin/documents.field_agency') }}</label>
                    <input type="text" id="new-name" name="name" maxlength="100" class="form-control mb-3" required>
                    <label class="form-label" for="new-kind">{{ __('admin/documents.agency_kind') }}</label>
                    <select id="new-kind" name="is_international" class="form-select">
                        <option value="1">{{ __('admin/documents.kind_international') }}</option>
                        <option value="0">{{ __('admin/documents.kind_domestic') }}</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('admin/common.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('admin/common.save') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit (one modal per row) --}}
    @foreach ($items as $item)
        <div class="modal fade" id="editItemModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ $route('update', $item) }}" class="modal-content">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('admin/common.edit') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label" for="name-{{ $item->id }}">{{ __('admin/documents.field_agency') }}</label>
                        <input type="text" id="name-{{ $item->id }}" name="name" value="{{ $item->name }}" maxlength="100" class="form-control mb-1" required>
                        @if ($item->documents_count > 0)
                            <div class="form-text mb-3">{{ __('admin/documents.agency_rename_hint') }}</div>
                        @else
                            <div class="mb-3"></div>
                        @endif
                        <label class="form-label" for="kind-{{ $item->id }}">{{ __('admin/documents.agency_kind') }}</label>
                        <select id="kind-{{ $item->id }}" name="is_international" class="form-select">
                            <option value="1" @selected($item->is_international)>{{ __('admin/documents.kind_international') }}</option>
                            <option value="0" @selected(! $item->is_international)>{{ __('admin/documents.kind_domestic') }}</option>
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('admin/common.cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('admin/common.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
