@extends('backend.layouts.app')
@section('title', 'Company Details')
@section('content')
    <div class="content">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h3 class="mb-0">{{ $company->name }}</h3>
            <div>
                <a href="{{ route('company-payments.index', ['company_id' => $company->id]) }}" class="btn btn-primary btn-sm">Pay company</a>
                <a href="{{ route('commission-receipts.index', ['company_id' => $company->id]) }}" class="btn btn-success btn-sm">Receive commission</a>
                <a href="{{ route('companies.index') }}" class="btn btn-alt-secondary btn-sm">Back</a>
            </div>
        </div>
        <p class="text-muted">Balances and totals through {{ now()->format('d-M-Y') }}.</p>
        <div class="row">
            @foreach ([
                'Purchases (gross)' => $summary['purchases'],
                'Paid to company' => $summary['paid'],
                'Outstanding to company' => $summary['due'],
                'Commission earned' => $summary['commission_earned'],
                'Commission received / instant' => $summary['commission_received'],
                'Commission receivable' => $summary['commission_due'],
            ] as $label => $amount)
                <div class="col-sm-6 col-xl-4">
                    <div class="block block-rounded"><div class="block-content block-content-full">
                        <div class="text-muted fs-sm">{{ $label }}</div>
                        <div class="fs-4 fw-bold">{{ number_format($amount, 2) }}</div>
                    </div></div>
                </div>
            @endforeach
        </div>
        <p class="text-muted fs-sm">Instant commission is included in commission received; deferred commission remains receivable until recorded as received.</p>
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Recent company payments</h3>
                <a href="{{ route('company-payments.index', ['company_id' => $company->id]) }}" class="btn btn-sm btn-alt-primary">All payments</a>
            </div>
            <div class="block-content">
                <div class="table-responsive"><table class="table table-bordered">
                    <thead><tr><th>Date</th><th>Method</th><th>Amount</th><th>Note</th></tr></thead>
                    <tbody>
                        @forelse ($company->payments as $payment)
                            <tr><td>{{ $payment->payment_date->format('d-M-Y') }}</td><td>{{ $payment->payment_method }}</td><td>{{ number_format($payment->amount, 2) }}</td><td>{{ $payment->note ?: '—' }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-center">No payments recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table></div>
            </div>
        </div>
    </div>
@endsection
