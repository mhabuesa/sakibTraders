@extends('backend.layouts.app')

@section('title', isset($user) ? __('users.edit') : __('users.create'))

@section('content')
    <div>
        <div class="block block-rounded">
            <div class="block-header">
                <h1 class="block-title">{{ isset($user) ? __('users.edit') : __('users.create') }}</h1>
                <a href="{{ route('users.index') }}" class="btn btn-alt-secondary btn-sm">{{ __('users.back') }}</a>
            </div>
            <div class="block-content">
                @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                <form method="POST" action="{{ isset($user) ? route('users.update', $user->id) : route('users.store') }}">
                    @csrf
                    @isset($user) @method('PUT') @endisset
                    <div class="mb-3"><label for="name" class="form-label">{{ __('users.name') }}</label>
                        <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $user->name ?? '') }}" maxlength="255" required></div>
                    <div class="mb-3"><label for="email" class="form-label">{{ __('users.email') }}</label>
                        <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $user->email ?? '') }}" maxlength="255" required></div>
                    <div class="mb-3"><label for="role" class="form-label">{{ __('users.role') }}</label>
                        <select id="role" name="role" class="form-select" required>
                            <option value="user" @selected(old('role', isset($user) && $user->is_admin ? 'admin' : 'user') === 'user')>{{ __('users.user') }}</option>
                            <option value="admin" @selected(old('role', isset($user) && $user->is_admin ? 'admin' : 'user') === 'admin')>{{ __('users.admin') }}</option>
                        </select></div>
                    <div class="mb-3"><label for="password" class="form-label">{{ __('users.password') }}</label>
                        <input id="password" name="password" type="password" class="form-control" autocomplete="new-password" @if (!isset($user)) required @endif>
                        @isset($user)<div class="form-text">{{ __('users.password_optional') }}</div>@endisset</div>
                    <div class="mb-3"><label for="password_confirmation" class="form-label">{{ __('users.password_confirmation') }}</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" @if (!isset($user)) required @endif></div>
                    <button class="btn btn-primary mb-3">{{ __('users.save') }}</button>
                </form>
            </div>
        </div>
    </div>
@endsection
