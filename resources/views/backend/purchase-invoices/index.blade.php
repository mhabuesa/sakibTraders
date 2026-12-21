@extends('backend.layouts.app')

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
                <h3 class="block-title">{{ __('invoices.list_title') }}</h3>
                <div class="block-options">
                    <a href="{{ route('invoices.trashed') }}" class="btn btn-alt-secondary btn-sm">{{ __('invoices.trash_title') }}</a>
                    <a href="{{ route('invoices.create') }}" class="btn btn-primary btn-sm">{{ __('navigation.new_invoice') }}</a>
                </div>
            </div>
            <div class="block-content">
                <p class="text-muted fs-sm">{{ __('invoices.trash_notice') }}</p>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>{{ __('invoices.number') }}</th>
                                <th>{{ __('invoices.date') }}</th>
                                <th>{{ __('invoices.company') }}</th>
                                <th>{{ __('invoices.gross') }}</th>
                                <th>{{ __('invoices.commission') }}</th>
                                <th>{{ __('invoices.payable') }}</th>
                                <th>{{ __('invoices.paid_amount') }}</th>
                                <th>{{ __('invoices.due') }}</th>
                                <th>{{ __('invoices.status') }}</th>
                                <th>{{ __('invoices.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody data-empty-message="{{ __('invoices.empty') }}" data-colspan="10">
                            @forelse ($invoices as $invoice)
                                <tr>
                                    <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a>
                                    </td>
                                    <td>{{ $invoice->invoice_date->format('d-M-Y') }}</td>
                                    <td>{{ $invoice->company->name }}</td>
                                    <td>{{ number_format((int) ($invoice->gross_amount)) }}</td>
                                    <td>{{ number_format((int) ($invoice->commission_amount)) }}
                                        ({{ __('invoices.'.$invoice->commission_type) }})</td>
                                    <td>{{ number_format((int) ($invoice->net_payable)) }}</td>
                                    <td>{{ number_format((int) ($invoice->paid_amount)) }}</td>
                                    <td>{{ number_format((int) ($invoice->due_amount)) }}</td>
                                    <td><span class="badge bg-secondary">{{ in_array($invoice->status, ['paid', 'partial', 'unpaid'], true) ? __('invoices.'.$invoice->status) : $invoice->status }}</span></td>
                                    <td>
                                        <a href="{{ route('invoices.edit', $invoice) }}" class="btn btn-sm btn-primary fa fa-edit" aria-label="{{ __('invoices.edit') }}" title="{{ __('invoices.edit') }}"></a>
                                        @can('delete-records')
                                        <form method="POST" action="{{ route('invoices.destroy', $invoice) }}" class="d-inline js-invoice-confirm" data-confirm="{{ __('invoices.confirm_trash') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-alt-danger" title="{{ __('invoices.trash') }}" aria-label="{{ __('invoices.trash') }}"><i class="fa fa-trash"></i></button>
                                        </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center">{{ __('invoices.empty') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@include('backend.purchase-invoices.partials.trash-confirmation')
