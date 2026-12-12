@extends('backend.layouts.app')

@section('content')
    <div class="content">
        <div class="block block-rounded">
            <div class="block-header"><h3 class="block-title">Year-End Commission Report</h3></div>
            <div class="block-content">
                <form method="GET" action="{{ route('commission-reports.index') }}" class="row g-3 mb-4">
                    <div class="col-md-5">
                        <label class="form-label">Company</label>
                        <select name="company_id" class="form-select" required>
                            <option value="">Select company</option>
                            @foreach ($companies as $company)
                                <option value="{{ $company->id }}" @selected($selectedCompany?->id === $company->id)>{{ $company->name }}{{ $company->trashed() ? ' (Deleted)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Year-end</label>
                        <input type="number" name="year" min="2000" max="2100" value="{{ $year }}" class="form-control" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary">Show report</button></div>
                </form>
                @if ($report)
                    <h5>{{ $selectedCompany->name }} — position at {{ \Illuminate\Support\Carbon::parse($report['year_end'])->format('d-M-Y') }}</h5>
                    <div class="row">
                        <div class="col-md-4"><div class="block block-rounded bg-body-light"><div class="block-content"><div class="fs-sm text-muted">Total Commission Earned</div><div class="fs-3 fw-bold">{{ number_format($report['earned'], 2) }}</div></div></div></div>
                        <div class="col-md-4"><div class="block block-rounded bg-body-light"><div class="block-content"><div class="fs-sm text-muted">Commission Received / Realized</div><div class="fs-3 fw-bold text-success">{{ number_format($report['realized'], 2) }}</div></div></div></div>
                        <div class="col-md-4"><div class="block block-rounded bg-body-light"><div class="block-content"><div class="fs-sm text-muted">Commission Receivable / Pending</div><div class="fs-3 fw-bold text-warning">{{ number_format($report['receivable'], 2) }}</div></div></div></div>
                    </div>
                @elseif ($companies->isEmpty())
                    <div class="alert alert-info">Create a company to view a commission report.</div>
                @else
                    <div class="text-muted">Select a company and year to view its year-end commission position. Totals include invoices and payouts through December 31 of the selected year.</div>
                @endif
            </div>
        </div>
    </div>
@endsection
