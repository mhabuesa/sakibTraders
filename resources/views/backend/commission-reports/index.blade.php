@extends('backend.layouts.app')

@section('content')
    <div>
        <div class="block block-rounded">
            <div class="block-header"><h3 class="block-title">{{ __('বছর শেষে কমিশনের হিসাব') }}</h3></div>
            <div class="block-content">
                <form method="GET" action="{{ route('commission-reports.index') }}" class="row g-3 mb-4">
                    <div class="col-md-5">
                        <label class="form-label">{{ __('কোম্পানি') }}</label>
                        <select name="company_id" class="form-select" required>
                            <option value="">{{ __('কোম্পানি নির্বাচন করুন') }}</option>
                            @foreach ($companies as $company)
                                <option value="{{ $company->id }}" @selected($selectedCompany?->id === $company->id)>{{ $company->name }}{{ $company->trashed() ? __(' (মুছে ফেলা)') : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">{{ __('বছর') }}</label>
                        <input type="number" name="year" min="2000" max="2100" value="{{ $year }}" class="form-control" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary">{{ __('হিসাব দেখুন') }}</button></div>
                </form>
                @if ($report)
                    <h5>{{ $selectedCompany->name }} — {{ __('accounts_as_of', ['date' => \Illuminate\Support\Carbon::parse($report['year_end'])->format('d-m-Y')]) }}</h5>
                    <div class="row">
                        <div class="col-md-4"><div class="block block-rounded bg-body-light"><div class="block-content"><div class="fs-sm text-muted">{{ __('মোট অর্জিত কমিশন') }}</div><div class="fs-3 fw-bold">৳ {{ number_format((int) ($report['earned'])) }}</div></div></div></div>
                        <div class="col-md-4"><div class="block block-rounded bg-body-light"><div class="block-content"><div class="fs-sm text-muted">{{ __('প্রাপ্ত ও বিলে সমন্বিত কমিশন') }}</div><div class="fs-3 fw-bold text-success">৳ {{ number_format((int) ($report['realized'])) }}</div></div></div></div>
                        <div class="col-md-4"><div class="block block-rounded bg-body-light"><div class="block-content"><div class="fs-sm text-muted">{{ __('কোম্পানির কাছে কমিশন পাওনা') }}</div><div class="fs-3 fw-bold text-warning">৳ {{ number_format((int) ($report['receivable'])) }}</div></div></div></div>
                    </div>
                    <p class="text-muted fs-sm">{{ __('আগের সব বছরসহ নির্বাচিত বছরের ৩১ ডিসেম্বর পর্যন্ত হিসাব। বিলে সঙ্গে সঙ্গে বাদ পাওয়া কমিশন প্রাপ্ত কমিশনের অন্তর্ভুক্ত।') }}</p>
                    @unless ($selectedCompany->trashed())
                        <a href="{{ route('commission-receipts.index', ['company_id' => $selectedCompany->id]) }}" class="btn btn-primary">{{ __('প্রাপ্ত কমিশন নিবন্ধন') }}</a>
                    @endunless
                @elseif ($companies->isEmpty())
                    <div class="alert alert-info">{{ __('কমিশনের হিসাব দেখতে আগে কোম্পানি তৈরি করুন।') }}</div>
                @else
                    <div class="text-muted">{{ __('কোম্পানি ও বছর বেছে নিন। নির্বাচিত বছরের ৩১ ডিসেম্বর পর্যন্ত আগের সব বছরের হিসাবসহ দেখানো হবে।') }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
