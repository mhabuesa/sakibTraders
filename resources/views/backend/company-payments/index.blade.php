@extends('backend.layouts.app')
@section('title', 'Company Payments')
@section('content')
    <div class="content">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Company Payments</h3>
            <a href="{{ route('companies.index') }}" class="btn btn-alt-secondary btn-sm">Companies</a>
        </div>
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <div class="row">
            <div class="col-xl-4">
                <div class="block block-rounded">
                    <div class="block-header block-header-default"><h3 class="block-title">Record a payment</h3></div>
                    <div class="block-content">
                        <form method="POST" action="{{ route('company-payments.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="company_id" class="form-label">Company</label>
                                <select id="company_id" name="company_id" class="form-select" required>
                                    <option value="">Select company</option>
                                    @foreach ($companies as $company)
                                        <option value="{{ $company->id }}" data-due="{{ number_format($company->outstanding ?? 0, 2, '.', '') }}" @selected($selectedCompany == $company->id)>{{ $company->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="alert alert-info py-2" role="status">Recorded outstanding (all invoice dates): <strong id="company-due">Select a company</strong></div>
                            <p class="text-muted fs-sm">Payments are applied to the oldest unpaid invoices dated on or before the payment date. The amount cannot exceed their outstanding balance.</p>
                            <div class="mb-3">
                                <label for="amount" class="form-label">Amount</label>
                                <div class="input-group"><span class="input-group-text">৳</span><input id="amount" type="number" name="amount" min="0.01" max="999999999999.99" step="0.01" value="{{ old('amount') }}" class="form-control" required></div>
                            </div>
                            <div class="mb-3">
                                <label for="payment_date" class="form-label">Payment date</label>
                                <input id="payment_date" type="date" name="payment_date" value="{{ old('payment_date', now()->toDateString()) }}" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label for="payment_method" class="form-label">Payment method</label>
                                <select id="payment_method" name="payment_method" class="form-select" required>
                                    <option value="">Select method</option>
                                    @foreach (['Cash', 'Bank', 'Mobile banking', 'Cheque'] as $method)
                                        <option @selected(old('payment_method') === $method)>{{ $method }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="note" class="form-label">Note (optional)</label>
                                <textarea id="note" name="note" maxlength="2000" rows="2" class="form-control">{{ old('note') }}</textarea>
                            </div>
                            <button class="btn btn-primary mb-3" @disabled($companies->isEmpty())>Record payment</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-xl-8">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">Payment history{{ $historyCompany ? ' (selected company)' : '' }}</h3>
                        @if ($historyCompany)<a href="{{ route('company-payments.index') }}" class="btn btn-sm btn-alt-secondary">Show all</a>@endif
                    </div>
                    <div class="block-content">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead><tr><th>Date</th><th>Company</th><th>Method</th><th>Amount</th><th>Details</th></tr></thead>
                                <tbody>
                                    @forelse ($payments as $payment)
                                        <tr>
                                            <td>{{ $payment->payment_date->format('d-M-Y') }}</td>
                                            <td>{{ $payment->company->name }}{{ $payment->company->trashed() ? ' (Deleted)' : '' }}</td>
                                            <td>{{ $payment->payment_method }}</td>
                                            <td>{{ number_format($payment->amount, 2) }}</td>
                                            <td>
                                                <details>
                                                    <summary>View</summary>
                                                    @if ($payment->note)<p class="mb-1">{{ $payment->note }}</p>@endif
                                                    @foreach ($payment->allocations as $allocation)
                                                        <div><a href="{{ route('invoices.show', $allocation->invoice) }}">{{ $allocation->invoice->invoice_number }}</a>: {{ number_format($allocation->amount, 2) }}</div>
                                                    @endforeach
                                                </details>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center">No payments recorded.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $payments->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('footer_scripts')
    <script>
        $(function() {
            function showDue() {
                const option = $('#company_id option:selected');
                $('#company-due').text(option.val() ? Number(option.attr('data-due')).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : 'Select a company');
            }
            $('#company_id').on('change', showDue);
            showDue();
        });
    </script>
@endpush
