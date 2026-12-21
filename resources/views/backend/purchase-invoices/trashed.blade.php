@extends('backend.layouts.app')

@section('title', __('invoices.trash_title'))

@section('content')
    <div>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">{{ __('invoices.trash_title') }}</h3>
                <a href="{{ route('invoices.index') }}" class="btn btn-alt-secondary btn-sm">{{ __('invoices.back_to_list') }}</a>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead><tr>
                            <th>{{ __('invoices.number') }}</th>
                            <th>{{ __('invoices.company') }}</th>
                            <th>{{ __('invoices.date') }}</th>
                            <th>{{ __('invoices.gross') }}</th>
                            <th>{{ __('invoices.deleted_at') }}</th>
                            <th>{{ __('invoices.actions') }}</th>
                        </tr></thead>
                        <tbody data-empty-message="{{ __('invoices.trash_empty') }}" data-colspan="6">
                            @forelse ($invoices as $invoice)
                                <tr>
                                    <td>{{ $invoice->invoice_number }}</td>
                                    <td>{{ $invoice->company->name }}{{ $invoice->company->trashed() ? __(' (মুছে ফেলা)') : '' }}</td>
                                    <td>{{ $invoice->invoice_date->format('d-m-Y') }}</td>
                                    <td>{{ number_format((int) ((float) $invoice->gross_amount)) }}</td>
                                    <td>{{ $invoice->deleted_at->format('d-m-Y H:i') }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('invoices.restore', $invoice->id) }}" class="d-inline js-invoice-confirm" data-confirm="{{ __('invoices.confirm_restore') }}">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="btn btn-sm btn-alt-success">{{ __('invoices.restore') }}</button>
                                        </form>
                                        @can('delete-records')
                                        <form method="POST" action="{{ route('invoices.forceDelete', $invoice->id) }}" class="d-inline js-invoice-confirm" data-confirm="{{ __('invoices.confirm_delete') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-alt-danger">{{ __('invoices.force_delete') }}</button>
                                        </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center">{{ __('invoices.trash_empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@include('backend.purchase-invoices.partials.trash-confirmation')
