@extends('backend.layouts.app')
@section('title', 'Commission Receipts')
@section('content')
    <div class="content">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h3 class="mb-1">Commission Receipts</h3>
                <p class="text-muted mb-0">Record deferred commission received from a company.</p>
            </div>
            <a href="{{ route('commission-reports.index') }}" class="btn btn-alt-secondary btn-sm">Commission report</a>
        </div>
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <div class="row">
            <div class="col-xl-4">
                <div class="block block-rounded">
                    <div class="block-header block-header-default"><h3 class="block-title">Receive commission</h3></div>
                    <div class="block-content">
                        <form method="POST" action="{{ route('commission-receipts.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="company_id" class="form-label">Company</label>
                                <select id="company_id" name="company_id" class="form-select" required>
                                    <option value="">Select company</option>
                                    @foreach ($companies as $company)
                                        <option value="{{ $company->id }}" @selected($selectedCompany == $company->id)>{{ $company->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="received_date" class="form-label">Received date</label>
                                <input id="received_date" type="date" name="received_date" value="{{ old('received_date', now()->toDateString()) }}" class="form-control" required>
                            </div>
                            <div class="alert alert-info py-2" role="status" aria-live="polite">
                                <div>Available to receive: <strong id="available-amount">Select a company and date</strong></div>
                                <div id="available-detail" class="fs-sm"></div>
                            </div>
                            <p class="text-muted fs-sm">Receipts are applied to the oldest deferred invoices dated on or before the received date. Already recorded receipts, including later-dated receipts, are excluded from the available amount.</p>
                            <div class="mb-3">
                                <label for="amount" class="form-label">Amount received</label>
                                <div class="input-group">
                                    <span class="input-group-text">৳</span>
                                    <input id="amount" type="number" name="amount" min="0.01" max="999999999999.99" step="0.01" value="{{ old('amount') }}" class="form-control" required>
                                </div>
                                <button id="use-available" type="button" class="btn btn-alt-primary btn-sm mt-2" disabled>Use available</button>
                            </div>
                            <div class="mb-3">
                                <label for="payment_method" class="form-label">Method (optional)</label>
                                <select id="payment_method" name="payment_method" class="form-select">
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
                            <button class="btn btn-primary mb-3" @disabled($companies->isEmpty())>Record receipt</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-xl-8">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">Receipt history{{ $historyCompany ? ' (selected company)' : '' }}</h3>
                        @if ($historyCompany)<a href="{{ route('commission-receipts.index') }}" class="btn btn-sm btn-alt-secondary">Show all</a>@endif
                    </div>
                    <div class="block-content">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead><tr><th>Date</th><th>Company</th><th>Method</th><th>Received</th><th>Allocations</th></tr></thead>
                                <tbody>
                                    @forelse ($receipts as $receipt)
                                        <tr>
                                            <td>{{ $receipt->received_date->format('d-M-Y') }}</td>
                                            <td>{{ $receipt->company->name }}{{ $receipt->company->trashed() ? ' (Deleted)' : '' }}</td>
                                            <td>{{ $receipt->payment_method ?: '—' }}</td>
                                            <td>{{ number_format($receipt->amount, 2) }}</td>
                                            <td><details><summary>View</summary>
                                                @if ($receipt->note)<p class="mb-1">{{ $receipt->note }}</p>@endif
                                                @foreach ($receipt->allocations as $allocation)
                                                    <div><a href="{{ route('invoices.show', $allocation->invoice) }}">{{ $allocation->invoice->invoice_number }}</a>: {{ number_format($allocation->amount, 2) }}</div>
                                                @endforeach
                                            </details></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center">No commission receipts recorded.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $receipts->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('footer_scripts')
    <script>
        $(function() {
            let request = null;
            let available = null;
            function updateAvailable() {
                if (request) request.abort();
                available = null;
                $('#use-available').prop('disabled', true);
                $('#available-detail').text('');
                const company = $('#company_id').val();
                const date = $('#received_date').val();
                if (!company || !date) {
                    $('#available-amount').text('Select a company and date');
                    return;
                }
                $('#available-amount').text('Loading...');
                request = $.ajax({
                    url: @json(route('commission-receipts.available')),
                    data: { company_id: company, received_date: date },
                    dataType: 'json'
                }).done(function(result) {
                    available = result.amount;
                    $('#available-amount').text(Number(available).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                    $('#available-detail').text(`${result.invoice_count} eligible invoice(s)`);
                    $('#use-available').prop('disabled', Number(available) <= 0);
                }).fail(function(xhr, status) {
                    if (status !== 'abort') {
                        $('#available-amount').text('Could not load balance. Change company or date to retry.');
                    }
                });
            }
            $('#company_id, #received_date').on('change', updateAvailable);
            $('#use-available').on('click', function() {
                if (available !== null) $('#amount').val(available).trigger('input');
            });
            updateAvailable();
        });
    </script>
@endpush
