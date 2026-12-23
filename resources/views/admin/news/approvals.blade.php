@extends('admin.layouts.mainlayout')

@php
    $pageTitle = __('admin/menuleft.news_sub.news_approval');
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
            <p class="text-muted">{{ __('admin/news.approvals_intro') }}</p>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 70px;">{{ __('admin/common.no') }}</th>
                            <th style="width: 110px;">{{ __('admin/news.cover') }}</th>
                            <th>{{ __('admin/news.col_title') }}</th>
                            <th style="width: 15%;">{{ __('admin/news.col_category') }}</th>
                            <th style="width: 140px;">{{ __('admin/news.col_creator') }}</th>
                            <th style="width: 150px;">{{ __('admin/news.col_submitted') }}</th>
                            <th style="width: 150px;">{{ __('admin/news.col_publish_on') }}</th>
                            <th style="width: 230px;">{{ __('admin/common.manage') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($posts as $post)
                            @php
                                $translation = $post->translations->firstWhere('locale', $defaultLocale) ?? $post->translations->first();
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><img src="{{ $post->cover_url }}" alt="" class="img-thumbnail" style="width: 90px; height: 60px; object-fit: cover;"></td>
                                <td>{{ $translation?->title ?? '-' }}</td>
                                <td>{{ $post->category?->nameFor($defaultLocale) ?? __('admin/news.no_category') }}</td>
                                <td>{{ $post->creator?->username ?? $post->creator?->email ?? '-' }}</td>
                                <td>{{ $post->submitted_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td>{{ $post->published_at?->format('d/m/Y H:i') ?? __('admin/news.on_approval') }}</td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <a href="{{ route('admin.news.preview', $post) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="{{ __('admin/news.preview') }}"><i class="bi bi-eye"></i></a>
                                        @if (\App\Helpers\PermissionHelper::canMenu(8))
                                            <a href="{{ route('admin.news.edit', $post) }}" class="btn btn-sm btn-warning" title="{{ __('admin/common.edit') }}"><i class="bi bi-pencil"></i></a>
                                        @endif
                                        <form method="POST" action="{{ route('admin.news.approvals.approve', $post) }}" data-confirm="{{ __('admin/news.confirm_approve') }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>{{ __('admin/news.approve') }}</button>
                                        </form>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $post->id }}"><i class="bi bi-arrow-return-left me-1"></i>{{ __('admin/news.reject') }}</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">{{ __('admin/news.approvals_empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Send back, with the reason (one modal per row) --}}
    @foreach ($posts as $post)
        <div class="modal fade" id="rejectModal{{ $post->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('admin.news.approvals.reject', $post) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('admin/news.reject') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label" for="reason-{{ $post->id }}">{{ __('admin/news.reject_reason') }}</label>
                        <textarea id="reason-{{ $post->id }}" name="reject_reason" rows="4" maxlength="1000" class="form-control" required></textarea>
                        <div class="form-text">{{ __('admin/news.reject_hint') }}</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('admin/common.cancel') }}</button>
                        <button type="submit" class="btn btn-danger">{{ __('admin/news.reject') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
