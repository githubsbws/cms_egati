@extends('admin.layouts.mainlayout')

@section('title', __('admin/menuleft.news_sub.news'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">{{ __('admin/menuleft.home') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('admin/menuleft.news_sub.news') }}</li>
@endsection

@section('content')
    @include('admin.layouts.partials.alerts')

    <div class="card">
        <div class="card-body">
            {{-- Toolbar: add + filters --}}
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <a href="{{ route('admin.news.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>
                    {{ __('admin/news.add') }}
                </a>
                <form method="GET" action="{{ route('admin.news.index') }}" class="d-flex flex-wrap gap-2">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" style="width: 240px;"
                           placeholder="{{ __('admin/news.search_placeholder') }}">
                    <select name="category" class="form-select" style="width: 200px;">
                        <option value="">{{ __('admin/news.all_categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->nameFor($defaultLocale) }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="form-select" style="width: 160px;">
                        <option value="">{{ __('admin/news.all_status') }}</option>
                        @foreach (\App\Models\Post::STATUSES as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('admin/news.status_'.$status) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> {{ __('admin/common.search') }}</button>
                    @if (request()->hasAny(['q', 'category', 'status']))
                        <a href="{{ route('admin.news.index') }}" class="btn btn-outline-secondary">{{ __('admin/common.reset') }}</a>
                    @endif
                </form>
            </div>
            {{-- Table --}}
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 70px;">{{ __('admin/common.no') }}</th>
                            <th style="width: 110px;">{{ __('admin/news.cover') }}</th>
                            <th>{{ __('admin/news.col_title') }}</th>
                            <th style="width: 15%;">{{ __('admin/news.col_category') }}</th>
                            <th style="width: 120px;">{{ __('admin/news.col_status') }}</th>
                            <th style="width: 140px;">{{ __('admin/news.col_creator') }}</th>
                            <th style="width: 15%;">{{ __('admin/news.col_published') }}</th>
                            <th style="width: 190px;">{{ __('admin/common.manage') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($posts as $post)
                            @php
                                $translation = $post->translations->firstWhere('locale', $defaultLocale) ?? $post->translations->first();
                            @endphp
                            <tr>
                                <td>{{ $posts->firstItem() + $loop->index }}</td>
                                <td><img src="{{ $post->cover_url }}" alt="" class="img-thumbnail" style="width: 90px; height: 60px; object-fit: cover;"></td>
                                <td>{{ $translation?->title ?? '-' }}</td>
                                <td>{{ $post->category?->nameFor($defaultLocale) ?? __('admin/news.no_category') }}</td>
                                <td>
                                    <span class="badge text-bg-{{ ['draft' => 'secondary', 'pending' => 'warning', 'published' => 'success'][$post->status] ?? 'secondary' }}">{{ __('admin/news.status_'.$post->status) }}</span>
                                </td>
                                <td>{{ $post->creator?->username ?? $post->creator?->email ?? '-' }}</td>
                                <td>{{ $post->published_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('admin.news.preview', $post) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="{{ __('admin/news.preview') }}"><i class="bi bi-eye"></i></a>
                                        @if ($post->isPending() && ! $canApprove)
                                            {{-- Waiting for approval: the writer cannot edit it, but can take it back --}}
                                            <form method="POST" action="{{ route('admin.news.withdraw', $post) }}" data-confirm="{{ __('admin/news.confirm_withdraw') }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="{{ __('admin/news.withdraw') }}"><i class="bi bi-arrow-counterclockwise"></i></button>
                                            </form>
                                        @else
                                            <a href="{{ route('admin.news.edit', $post) }}" class="btn btn-sm btn-warning" title="{{ __('admin/common.edit') }}"><i class="bi bi-pencil"></i></a>
                                        @endif
                                        @if ($post->status === 'draft' || $canApprove)
                                            <form method="POST" action="{{ route('admin.news.destroy', $post) }}" data-confirm="{{ __('admin/news.confirm_delete') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="{{ __('admin/common.delete') }}"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">{{ __('admin/common.no_data') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3 d-flex justify-content-end">
                {{ $posts->links() }}
            </div>
        </div>
    </div>
@endsection