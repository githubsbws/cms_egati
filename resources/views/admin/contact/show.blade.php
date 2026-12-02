@extends('admin.layouts.mainlayout')

@php $pageTitle = __('admin/menuleft.contact_sub.contact_messages'); @endphp

@section('title', $pageTitle)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">{{ __('admin/menuleft.home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.contact.messages.index') }}">{{ $pageTitle }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $message->name }}</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">{{ __('admin/contact.col_date') }}</dt>
                <dd class="col-sm-9">{{ $message->created_at->format('d/m/Y H:i') }}</dd>
                <dt class="col-sm-3">{{ __('admin/common.fullname') }}</dt>
                <dd class="col-sm-9">{{ $message->name }}</dd>
                <dt class="col-sm-3">{{ __('admin/common.email') }}</dt>
                <dd class="col-sm-9"><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></dd>
                @if ($message->phone)
                    <dt class="col-sm-3">{{ __('admin/common.phone') }}</dt>
                    <dd class="col-sm-9">{{ $message->phone }}</dd>
                @endif
                @if ($message->organization)
                    <dt class="col-sm-3">{{ __('admin/contact.organization') }}</dt>
                    <dd class="col-sm-9">{{ $message->organization }}</dd>
                @endif
                <dt class="col-sm-3">{{ __('admin/contact.col_topic') }}</dt>
                <dd class="col-sm-9">{{ __("admin/contact.topic_{$message->topic}") }}</dd>
                <dt class="col-sm-3">{{ __('admin/contact.col_message') }}</dt>
                <dd class="col-sm-9" style="white-space: pre-line;">{{ $message->message }}</dd>
            </dl>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a href="{{ route('admin.contact.messages.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> {{ __('admin/common.back') }}</a>
            <form method="POST" action="{{ route('admin.contact.messages.destroy', $message) }}" onsubmit="return confirm(@js(__('admin/common.confirm_delete_message')));">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i> {{ __('admin/common.delete') }}</button>
            </form>
        </div>
    </div>
@endsection
