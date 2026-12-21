@extends('backend.layouts.app')
@section('title', __('navigation.company_report'))
@section('content')
    <div>
        <div class="block block-rounded">
            <div class="block-header"><h3 class="block-title">{{ __('কোম্পানির ক্রয়, পরিশোধ ও কমিশন প্রতিবেদন') }}</h3></div>
            <div class="block-content">
                @if ($errors->any())
                    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                <form method="GET" action="{{ route('company-reports.index') }}" class="row g-3 mb-3">
                    <div class="col-sm-3">
                        <label for="company_id" class="form-label">{{ __('কোম্পানি') }}</label>
                        <select id="company_id" name="company_id" class="form-select">
                            <option value="">{{ __('সকল কোম্পানি') }}</option>
                            @foreach ($companies as $company)
                                <option value="{{ $company->id }}" @selected(old('company_id', request('company_id')) == $company->id)>{{ $company->name }}{{ $company->trashed() ? __(' (মুছে ফেলা)') : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <label for="year" class="form-label">{{ __('বছর') }}</label>
                        <input id="year" type="number" name="year" min="1900" max="2100" value="{{ old('year', request('year')) }}" class="form-control" placeholder="{{ __('example_year', ['year' => now()->year]) }}">
                    </div>
                    <div class="col-sm-3">
                        <label for="from" class="form-label">{{ __('শুরুর তারিখ') }}</label>
                        <input id="from" type="date" name="from" value="{{ old('from', request('from')) }}" class="form-control">
                    </div>
                    <div class="col-sm-3">
                        <label for="to" class="form-label">{{ __('শেষের তারিখ') }}</label>
                        <input id="to" type="date" name="to" value="{{ old('to', request('to')) }}" class="form-control">
                    </div>
                    <div class="col-sm-3 d-flex align-items-end gap-2">
                        <button class="btn btn-primary">{{ __('প্রতিবেদন দেখুন') }}</button>
                        <a href="{{ route('company-reports.index') }}" class="btn btn-alt-secondary">{{ __('পুনরায় নির্বাচন') }}</a>
                    </div>
                </form>
                <p class="text-muted fs-sm">{{ __('একটি বছর অথবা তারিখের সীমা নির্বাচন করুন। কিছু নির্বাচন না করলে চলতি বছরের শুরু থেকে আজ পর্যন্ত প্রতিবেদন দেখানো হবে। শুধু শেষের তারিখ দিলে আগের সব লেনদেন অন্তর্ভুক্ত হবে।') }}</p>
                <div class="alert alert-info py-2">
                    <strong>{{ __('হিসাব বোঝার উপায়:') }}</strong> {{ __('report_explanation') }}
                </div>
                <h5>{{ __('report_period', ['from' => \Illuminate\Support\Carbon::parse($from)->format('d-m-Y'), 'to' => \Illuminate\Support\Carbon::parse($to)->format('d-m-Y')]) }}</h5>
                @if (request()->filled('company_id') && $rows->isNotEmpty())
                    @php($selectedRow = $rows->first())
                    <h5 class="mt-4">{{ $selectedRow['company']->name }} — {{ __('সংক্ষিপ্ত হিসাব') }}</h5>
                    <div class="row">
                        @foreach ([
                            'পণ্য ক্রয় (নির্বাচিত সময়ে)' => $selectedRow['purchases'],
                            'পরিশোধ (নির্বাচিত সময়ে)' => $selectedRow['paid'],
                            'কোম্পানিকে প্রদেয় বকেয়া (শেষ তারিখ পর্যন্ত)' => $selectedRow['due'],
                            'অর্জিত কমিশন (নির্বাচিত সময়ে)' => $selectedRow['commission_earned'],
                            'প্রাপ্ত ও সমন্বিত কমিশন (নির্বাচিত সময়ে)' => $selectedRow['commission_received'],
                            'কোম্পানির কাছে কমিশন পাওনা (শেষ তারিখ পর্যন্ত)' => $selectedRow['commission_due'],
                        ] as $label => $amount)
                            <div class="col-sm-6 col-xl-4">
                                <div class="block block-rounded bg-body-light">
                                    <div class="block-content block-content-full">
                                        <div class="fs-sm text-muted">{{ __($label) }}</div>
                                        <div class="fs-4 fw-bold">৳ {{ number_format((int) ($amount)) }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead><tr><th>{{ __('কোম্পানি') }}</th><th>{{ __('পণ্য ক্রয়') }}</th><th>{{ __('পরিশোধ') }}</th><th>{{ __('প্রদেয় বকেয়া') }}</th><th>{{ __('অর্জিত কমিশন') }}</th><th>{{ __('প্রাপ্ত ও সমন্বিত কমিশন') }}</th><th>{{ __('কমিশন পাওনা') }}</th><th>{{ __('পরবর্তী পদক্ষেপ') }}</th></tr></thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr>
                                    <td>{{ $row['company']->name }}{{ $row['company']->trashed() ? __(' (মুছে ফেলা)') : '' }}</td>
                                    <td>{{ number_format((int) ($row['purchases'])) }}</td>
                                    <td>{{ number_format((int) ($row['paid'])) }}</td>
                                    <td>{{ number_format((int) ($row['due'])) }}</td>
                                    <td>{{ number_format((int) ($row['commission_earned'])) }}</td>
                                    <td>{{ number_format((int) ($row['commission_received'])) }}</td>
                                    <td>{{ number_format((int) ($row['commission_due'])) }}</td>
                                    <td>
                                        <a href="{{ route('company-payments.index', ['company_id' => $row['company']->id]) }}" class="btn btn-sm btn-alt-primary mb-1">{{ __('পেমেন্ট ও প্রতিবেদন') }}</a>
                                        @unless ($row['company']->trashed())
                                            <a href="{{ route('commission-receipts.index', ['company_id' => $row['company']->id]) }}" class="btn btn-sm btn-alt-info mb-1">{{ __('প্রাপ্ত কমিশন নিবন্ধন') }}</a>
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center">{{ __('কোনো কোম্পানি পাওয়া যায়নি।') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
