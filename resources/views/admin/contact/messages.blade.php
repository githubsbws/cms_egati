@extends('admin.layouts.mainlayout')

@php $pageTitle = __('admin/menuleft.contact_sub.contact_messages'); @endphp

@section('title', $pageTitle)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">{{ __('admin/menuleft.home') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
@endsection

@section('content')
    @include('admin.layouts.partials.alerts')

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="search" name="q" value="{{ request('q') }}" maxlength="100" class="form-control" placeholder="{{ __('admin/contact.search_placeholder') }}">
                </div>
                <div class="col-md-3">
                    <select name="topic" class="form-select">
                        <option value="">{{ __('admin/contact.all_topics') }}</option>
                        @foreach (\App\Models\ContactMessage::TOPICS as $topic)
                            <option value="{{ $topic }}" @selected(request('topic') === $topic)>{{ __("admin/contact.topic_{$topic}") }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="unread" value="1" id="unread" @checked(request()->boolean('unread'))>
                        <label class="form-check-label" for="unread">{{ __('admin/contact.only_unread') }} ({{ $unreadCount }})</label>
                    </div>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-search me-1"></i> {{ __('admin/common.search') }}</button>
                    <a href="{{ route('admin.contact.messages.index') }}" class="btn btn-outline-secondary">{{ __('admin/common.reset') }}</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 150px;">{{ __('admin/contact.col_date') }}</th>
                            <th>{{ __('admin/contact.col_sender') }}</th>
                            <th style="width: 190px;">{{ __('admin/contact.col_topic') }}</th>
                            <th>{{ __('admin/contact.col_message') }}</th>
                            <th style="width: 110px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($messages as $message)
                            <tr class="{{ $message->read_at ? '' : 'fw-semibold' }}">
                                <td class="small text-nowrap">{{ $message->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    {{ $message->name }}
                                    @unless ($message->read_at)
                                        <span class="badge text-bg-primary ms-1">{{ __('admin/contact.new') }}</span>
                                    @endunless
                                    <div class="small text-muted fw-normal">{{ $message->email }}@if ($message->organization) · {{ $message->organization }}@endif</div>
                                </td>
                                <td>{{ __("admin/contact.topic_{$message->topic}") }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($message->message, 90) }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.contact.messages.show', $message) }}" class="btn btn-sm btn-primary" title="{{ __('admin/contact.open') }}"><i class="bi bi-envelope-open"></i></a>
                                    <form method="POST" action="{{ route('admin.contact.messages.destroy', $message) }}" class="d-inline" onsubmit="return confirm(@js(__('admin/common.confirm_delete_message')));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="{{ __('admin/common.delete') }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">{{ __('admin/common.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $messages->links() }}</div>
        </div>
    </div>
@endsection
