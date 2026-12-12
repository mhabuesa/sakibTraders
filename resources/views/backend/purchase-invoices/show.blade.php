@extends('backend.layouts.app')

@section('content')
    <div class="content">
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">Invoice {{ $invoice->invoice_number }}</h3>
                <div class="block-options"><a href="{{ route('invoices.index') }}" class="btn btn-alt-secondary btn-sm">All invoices</a></div>
            </div>
            <div class="block-content">
                <div class="row mb-4">
                    <div class="col-md-4"><strong>Company:</strong> {{ $invoice->company->name }}</div>
                    <div class="col-md-4"><strong>Date:</strong> {{ $invoice->invoice_date->format('d-M-Y') }}</div>
                    <div class="col-md-4"><strong>Status:</strong> {{ ucfirst($invoice->status) }}</div>
                    <div class="col-md-4">
                        <strong>Commission:</strong> {{ number_format($invoice->commission_amount, 2) }}
                        @if ($invoice->commission_basis === 'percentage')
                            at {{ rtrim(rtrim(number_format($invoice->commission_rate, 4, '.', ''), '0'), '.') }}%
                        @else
                            <span>(flat)</span>
                        @endif
                        <span>({{ $invoice->commission_type }})</span>
                    </div>
                    <div class="col-md-4"><strong>Gross:</strong> {{ number_format($invoice->gross_amount, 2) }}</div>
                    <div class="col-md-4"><strong>Net payable:</strong> {{ number_format($invoice->net_payable, 2) }}</div>
                    <div class="col-md-4"><strong>Paid:</strong> {{ number_format($invoice->paid_amount, 2) }}</div>
                    <div class="col-md-4"><strong>Due:</strong> {{ number_format($invoice->due_amount, 2) }}</div>
                    @if ($invoice->commission_type === 'deferred')
                        <div class="col-md-4"><strong>Commission pending:</strong> {{ number_format($commissionDue, 2) }}</div>
                    @endif
                </div>
                <h5>Invoice items</h5>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered">
                        <thead><tr><th>Product</th><th>Quantity</th><th>Unit price</th><th>Line total</th></tr></thead>
                        <tbody>
                            @foreach ($invoice->items as $item)
                                <tr><td>{{ $item->product->name }}</td><td>{{ $item->quantity }}</td><td>{{ number_format($item->unit_price, 2) }}</td><td>{{ number_format($item->line_total, 2) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ((float) $invoice->due_amount > 0)
                    <a href="{{ route('company-payments.index', ['company_id' => $invoice->company_id]) }}" class="btn btn-primary mb-4">Pay company balance</a>
                @endif
                @if ($invoice->commission_type === 'deferred' && $commissionDue > 0)
                    <a href="{{ route('commission-receipts.index', ['company_id' => $invoice->company_id]) }}" class="btn btn-alt-success mb-4">Receive company commission</a>
                @endif

                <div class="row">
                    <div class="col-lg-6">
                        <h5>Payments allocated to this invoice</h5>
                        <table class="table table-bordered">
                            <thead><tr><th>Date</th><th>Method</th><th>Amount</th><th>Note</th></tr></thead>
                            <tbody>
                                @forelse ($invoice->payments as $payment)
                                    <tr><td>{{ $payment->payment_date->format('d-M-Y') }}</td><td>{{ $payment->payment_method }}</td><td>{{ number_format($payment->amount, 2) }}</td><td>{{ $payment->note ?: '—' }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="text-center">No payments recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="col-lg-6">
                        <h5>Commission receipts allocated to this invoice</h5>
                        <table class="table table-bordered">
                            <thead><tr><th>Date</th><th>Method</th><th>Amount</th><th>Note</th></tr></thead>
                            <tbody>
                                @forelse ($invoice->commissionPayouts as $payout)
                                    <tr><td>{{ $payout->received_date->format('d-M-Y') }}</td><td>{{ $payout->payment_method ?: '—' }}</td><td>{{ number_format($payout->amount, 2) }}</td><td>{{ $payout->note ?: '—' }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="text-center">No commission payouts recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
