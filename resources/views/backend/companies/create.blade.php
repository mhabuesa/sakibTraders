@extends('backend.layouts.app')
@section('title', 'Add Company')
@section('content')
    <div class="content">
        <div class="row">
            <div class="col-lg-6 m-auto">
                <div class="block block-rounded">
                    <div class="block-header">
                        <h3 class="block-title">Add Company</h3>
                    </div>
                    <div class="block-content">
                        <form method="POST" action="{{ route('companies.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Company name</label>
                                <input name="name" value="{{ old('name') }}" required maxlength="255"
                                    class="form-control @error('name') is-invalid @enderror">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input name="phone" value="{{ old('phone') }}" class="form-control">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address" rows="3" class="form-control">{{ old('address') }}</textarea>
                                @error('address')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="text-end">
                                <button class="btn btn-primary mb-3">Save Company</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
