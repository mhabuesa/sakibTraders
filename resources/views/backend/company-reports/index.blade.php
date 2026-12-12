@extends('backend.layouts.app')
@section('title', 'Company Report')
@section('content')
    <div class="content">
        <div class="block block-rounded">
            <div class="block-header"><h3 class="block-title">Company Purchase and Payment Report</h3></div>
            <div class="block-content">
                @if ($errors->any())
                    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                <form method="GET" action="{{ route('company-reports.index') }}" class="row g-3 mb-3">
                    <div class="col-sm-3">
                        <label for="company_id" class="form-label">Company</label>
                        <select id="company_id" name="company_id" class="form-select">
                            <option value="">All companies</option>
                            @foreach ($companies as $company)
                                <option value="{{ $company->id }}" @selected(old('company_id', request('company_id')) == $company->id)>{{ $company->name }}{{ $company->trashed() ? ' (Deleted)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <label for="year" class="form-label">Year</label>
                        <input id="year" type="number" name="year" min="1900" max="2100" value="{{ old('year', request('year')) }}" class="form-control" placeholder="e.g. {{ now()->year }}">
                    </div>
                    <div class="col-sm-3">
                        <label for="from" class="form-label">From date</label>
                        <input id="from" type="date" name="from" value="{{ old('from', request('from')) }}" class="form-control">
                    </div>
                    <div class="col-sm-3">
                        <label for="to" class="form-label">To date</label>
                        <input id="to" type="date" name="to" value="{{ old('to', request('to')) }}" class="form-control">
                    </div>
                    <div class="col-sm-3 d-flex align-items-end gap-2">
                        <button class="btn btn-primary">Show</button>
                        <a href="{{ route('company-reports.index') }}" class="btn btn-alt-secondary">Reset</a>
                    </div>
                </form>
                <p class="text-muted fs-sm">Choose either a year or a date range. If no dates are selected, the current year through today is shown; a missing start date includes earlier history. Purchases, payments and commissions are for the period; outstanding and receivable are balances through the end date. Instant commission counts as received on the invoice date.</p>
                <h5>{{ \Illuminate\Support\Carbon::parse($from)->format('d-M-Y') }} to {{ \Illuminate\Support\Carbon::parse($to)->format('d-M-Y') }}</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead><tr><th>Company</th><th>Purchases (gross)</th><th>Paid</th><th>Outstanding at end</th><th>Commission earned</th><th>Commission received / instant</th><th>Commission receivable at end</th></tr></thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr>
                                    <td>{{ $row['company']->name }}{{ $row['company']->trashed() ? ' (Deleted)' : '' }}</td>
                                    <td>{{ number_format($row['purchases'], 2) }}</td>
                                    <td>{{ number_format($row['paid'], 2) }}</td>
                                    <td>{{ number_format($row['due'], 2) }}</td>
                                    <td>{{ number_format($row['commission_earned'], 2) }}</td>
                                    <td>{{ number_format($row['commission_received'], 2) }}</td>
                                    <td>{{ number_format($row['commission_due'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center">No companies found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
