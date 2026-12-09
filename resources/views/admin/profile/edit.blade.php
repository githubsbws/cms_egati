@extends('admin.layouts.mainlayout')

@php
    $pageTitle = __('admin/profile.title');
@endphp

@section('title', $pageTitle)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">{{ __('admin/menuleft.home') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-6">
            <form method="POST" action="{{ route('admin.profile.update') }}" novalidate>
                @csrf
                @method('PUT')

                <div class="card">
                    <div class="card-header"><strong>{{ __('admin/profile.account') }}</strong></div>
                    <div class="card-body">
                        <p class="text-muted small">{{ __('admin/profile.account_hint') }}</p>

                        <div class="mb-3">
                            <label class="form-label" for="username">{{ __('admin/common.username') }}</label>
                            <input type="text" id="username" class="form-control" value="{{ $user->username }}" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="email">{{ __('admin/common.email') }}</label>
                            <input type="email" id="email" class="form-control" value="{{ $user->email }}" disabled>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="group">{{ __('admin/profile.group') }}</label>
                            <input type="text" id="group" class="form-control" value="{{ $user->adminGroup?->group_name }}" disabled>
                        </div>

                        <h6 class="mb-3">{{ __('admin/profile.personal') }}</h6>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="firstname">{{ __('admin/common.firstname') }} <span class="text-danger">*</span></label>
                                <input type="text" id="firstname" name="firstname" maxlength="255" required
                                       value="{{ old('firstname', $profile?->firstname) }}"
                                       class="form-control @error('firstname') is-invalid @enderror">
                                @error('firstname')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="lastname">{{ __('admin/common.lastname') }} <span class="text-danger">*</span></label>
                                <input type="text" id="lastname" name="lastname" maxlength="255" required
                                       value="{{ old('lastname', $profile?->lastname) }}"
                                       class="form-control @error('lastname') is-invalid @enderror">
                                @error('lastname')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label" for="phone">{{ __('admin/common.phone') }}</label>
                            <input type="text" id="phone" name="phone" maxlength="50" autocomplete="tel"
                                   value="{{ old('phone', $profile?->phone) }}"
                                   class="form-control @error('phone') is-invalid @enderror">
                            @error('phone')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> {{ __('admin/common.save') }}</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-6">
            <form method="POST" action="{{ route('admin.profile.password.update') }}" novalidate>
                @csrf
                @method('PUT')

                <div class="card">
                    <div class="card-header"><strong>{{ __('admin/profile.change_password') }}</strong></div>
                    <div class="card-body">
                        <p class="text-muted small">{{ __('admin/profile.password_hint') }}</p>

                        <div class="mb-3">
                            <label class="form-label" for="current_password">{{ __('admin/profile.current_password') }} <span class="text-danger">*</span></label>
                            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required
                                   class="form-control @error('current_password', 'password') is-invalid @enderror">
                            @error('current_password', 'password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">{{ __('admin/profile.new_password') }} <span class="text-danger">*</span></label>
                            <input type="password" id="password" name="password" autocomplete="new-password" minlength="12" required
                                   class="form-control @error('password', 'password') is-invalid @enderror">
                            @error('password', 'password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-0">
                            <label class="form-label" for="password_confirmation">{{ __('admin/profile.new_password_confirmation') }} <span class="text-danger">*</span></label>
                            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="12" required
                                   class="form-control">
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-key me-1"></i> {{ __('admin/profile.change_password') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
