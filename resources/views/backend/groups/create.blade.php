@extends('backend.layouts.app')

@section('content')
    <div class="col-6 mx-auto">
        <div class="content">
            <div class="block block-rounded">
                <div class="block-header d-flex align-items-center">
                    <h3 class="block-title">Add New Group</h3>
                    <div class="block-options">
                        <a href="{{ route('groups.index') }}" class="btn btn-alt-secondary btn-sm">Back to List</a>
                    </div>
                </div>
                <div class="block-content">
                    <form action="{{ route('groups.store') }}" method="POST">
                        @csrf
                        <div class="mb-4">
                            <label class="form-label">Group Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name') }}" placeholder="Enter group name">
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="block-content footer mb-3 d-flex justify-content-between">
                            <a href="{{ route('groups.index') }}" class="btn btn-alt-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Save Group</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
