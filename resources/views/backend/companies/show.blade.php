@extends('backend.layouts.app')
@section('title', 'কোম্পানির হিসাব')
@section('content')
    <div>
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h3 class="mb-0">{{ $company->name }}</h3>
            <div>
                <a href="{{ route('company-payments.index', ['company_id' => $company->id]) }}" class="btn btn-primary btn-sm">পেমেন্ট নিবন্ধন ও প্রতিবেদন</a>
                <a href="{{ route('commission-receipts.index', ['company_id' => $company->id]) }}" class="btn btn-success btn-sm">প্রাপ্ত কমিশন নিবন্ধন</a>
                <a href="{{ route('companies.index') }}" class="btn btn-alt-secondary btn-sm">কোম্পানির তালিকা</a>
            </div>
        </div>
        <p class="text-muted">{{ now()->format('d-m-Y') }} পর্যন্ত সমস্ত হিসাব।</p>
        <div class="row">
            @foreach ([
                'মোট পণ্য ক্রয়' => $summary['purchases'],
                'কোম্পানিকে মোট পরিশোধ' => $summary['paid'],
                'কোম্পানিকে প্রদেয় বকেয়া' => $summary['due'],
                'মোট অর্জিত কমিশন' => $summary['commission_earned'],
                'প্রাপ্ত ও বিলে সমন্বিত কমিশন' => $summary['commission_received'],
                'কোম্পানির কাছে কমিশন পাওনা' => $summary['commission_due'],
            ] as $label => $amount)
                <div class="col-sm-6 col-xl-4">
                    <div class="block block-rounded"><div class="block-content block-content-full">
                        <div class="text-muted fs-sm">{{ $label }}</div>
                        <div class="fs-4 fw-bold">৳ {{ number_format($amount, 2) }}</div>
                    </div></div>
                </div>
            @endforeach
        </div>
        <p class="text-muted fs-sm">বিলে তাৎক্ষণিক সমন্বিত কমিশন প্রাপ্ত কমিশনের অন্তর্ভুক্ত। পরবর্তী কমিশন প্রাপ্তির তথ্য সংরক্ষণ না করা পর্যন্ত সেটি পাওনা থাকবে। কোম্পানিকে প্রদেয় বকেয়া ও কমিশন পাওনা আলাদা হিসাব।</p>
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">সাম্প্রতিক পেমেন্ট</h3>
                <a href="{{ route('company-payments.index', ['company_id' => $company->id]) }}" class="btn btn-sm btn-alt-primary">পেমেন্ট প্রতিবেদন</a>
            </div>
            <div class="block-content">
                <div class="table-responsive"><table class="table table-bordered">
                    <thead><tr><th>তারিখ</th><th>পদ্ধতি</th><th>টাকা</th><th>মন্তব্য</th></tr></thead>
                    <tbody>
                        @forelse ($company->payments as $payment)
                            <tr><td>{{ $payment->payment_date->format('d-m-Y') }}</td><td>{{ ['Cash' => 'নগদ', 'Bank' => 'ব্যাংক', 'Mobile banking' => 'মোবাইল ব্যাংকিং', 'Cheque' => 'চেক'][$payment->payment_method] ?? $payment->payment_method }}</td><td>{{ number_format($payment->amount, 2) }}</td><td>{{ $payment->note ?: '—' }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-center">টাকা দেওয়ার কোনো হিসাব নেই।</td></tr>
                        @endforelse
                    </tbody>
                </table></div>
            </div>
        </div>
    </div>
@endsection
