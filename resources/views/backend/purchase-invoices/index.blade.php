@extends('backend.layouts.app')

@section('content')
    <div class="content">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">Company Purchase Invoices</h3>
                <div class="block-options"><a href="{{ route('invoices.create') }}" class="btn btn-primary btn-sm">New
                        Invoice</a></div>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Date</th>
                                <th>Company</th>
                                <th>Gross</th>
                                <th>Commission</th>
                                <th>Net Payable</th>
                                <th>Paid</th>
                                <th>Due</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($invoices as $invoice)
                                <tr>
                                    <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a>
                                    </td>
                                    <td>{{ $invoice->invoice_date->format('d-M-Y') }}</td>
                                    <td>{{ $invoice->company->name }}</td>
                                    <td>{{ number_format($invoice->gross_amount, 2) }}</td>
                                    <td>{{ number_format($invoice->commission_amount, 2) }}
                                        ({{ $invoice->commission_type }})</td>
                                    <td>{{ number_format($invoice->net_payable, 2) }}</td>
                                    <td>{{ number_format($invoice->paid_amount, 2) }}</td>
                                    <td>{{ number_format($invoice->due_amount, 2) }}</td>
                                    <td><span class="badge bg-secondary">{{ ucfirst($invoice->status) }}</span></td>
                                    <td>
                                        <a href="{{ route('invoices.edit', $invoice) }}" class="btn btn-sm btn-primary fa fa-edit"></a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center">No purchase invoices found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
