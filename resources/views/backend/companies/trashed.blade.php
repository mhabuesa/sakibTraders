@extends('backend.layouts.app')

@section('title', __('Deleted Companies'))
@section('content')
    <div>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">{{ __('Deleted Companies') }}</h3>
                <a href="{{ route('companies.index') }}" class="btn btn-primary btn-sm">
                    <i class="fa fa-arrow-left me-1"></i> All Companies
                </a>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>{{ __('Company') }}</th>
                                <th>{{ __('Phone') }}</th>
                                <th>{{ __('Deleted Date') }}</th>
                                <th>{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody data-empty-message="{{ __('No deleted companies found.') }}" data-colspan="4">
                            @forelse ($companies as $company)
                                <tr>
                                    <td>{{ $company->name }}</td>
                                    <td>{{ $company->phone ?: '—' }}</td>
                                    <td>{{ $company->deleted_at->format('d-M-y') }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('companies.restore', $company->id) }}" class="d-inline js-company-confirm"
                                            data-title="{{ __('Restore company?') }}" data-text="This will move the company back to the active list."
                                            data-icon="question" data-confirm-text="Yes, restore it!">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="btn btn-sm btn-alt-success" title="{{ __('Restore') }}" aria-label="Restore {{ $company->name }}"><i class="fa fa-undo"></i></button>
                                        </form>
                                        @can('delete-records')
                                        <form method="POST" action="{{ route('companies.forceDelete', $company->id) }}" class="d-inline js-company-confirm"
                                            data-title="{{ __('Permanently delete company?') }}" data-text="This cannot be undone."
                                            data-icon="error" data-confirm-text="Yes, permanently delete it!">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-alt-danger" title="Permanently delete" aria-label="Permanently delete {{ $company->name }}"><i class="fa fa-trash"></i></button>
                                        </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center">{{ __('No deleted companies found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@include('backend.companies.partials.confirmation')
