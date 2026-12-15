@extends('backend.layouts.app')

@section('content')
    <div>
        <div class="block block-rounded">
            <div class="block-header d-flex align-items-center">
                <h3 class="block-title">{{ __('Add New Product') }}</h3>
                <div class="block-options">
                    <a href="{{ route('products.index') }}" class="btn btn-alt-secondary btn-sm">{{ __('Back to List') }}</a>
                </div>
            </div>
            <div class="block-content">
                <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label">{{ __('Product Name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name"
                                    class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}"
                                    placeholder="{{ __('Enter product name') }}">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label">{{ __('Company') }} <span class="text-danger">*</span></label>
                                <select name="company_id" class="form-select @error('company_id') is-invalid @enderror" required>
                                    <option value="">{{ __('Select Company') }}</option>
                                    @foreach ($companies as $company)
                                        <option value="{{ $company->id }}" @selected(old('company_id') == $company->id)>
                                            {{ $company->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('company_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label">{{ __('Group Name') }} <span class="text-danger">*</span></label>
                                <select name="group_id" class="form-select @error('group_id') is-invalid @enderror"
                                    required>
                                    <option value="">{{ __('Select Group') }}</option>
                                    @foreach ($groups as $group)
                                        <option value="{{ $group->id }}"
                                            {{ old('group_id') == $group->id ? 'selected' : '' }}>{{ $group->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('group_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label">
                                    {{ __('Image') }} <small class="text-muted">{{ __('(Optional)') }}</small>
                                </label>

                                <input type="file" name="image" id="image" accept="image/*"
                                    class="form-control @error('image') is-invalid @enderror">

                                @error('image')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-4 text-center">
                                <label class="form-label d-block text-start">{{ __('Preview Image') }}</label>

                                <img id="previewImage" src="{{ asset('images/preview.png') }}" alt="Preview Image"
                                    class="img-fluid rounded border " width="200">
                            </div>
                        </div>
                    </div>
                    <div class="block-content footer mb-3">
                        <button type="submit" class="btn btn-primary">{{ __('Save Product') }}</button>
                        <a href="{{ route('products.index') }}" class="btn btn-alt-secondary">{{ __('Cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('footer_scripts')
    <script>
        document.getElementById('image').addEventListener('change', function(event) {
            const file = event.target.files[0];

            if (file) {
                const reader = new FileReader();

                reader.onload = function(e) {
                    document.getElementById('previewImage').src = e.target.result;
                };

                reader.readAsDataURL(file);
            }
        });
    </script>
@endpush
