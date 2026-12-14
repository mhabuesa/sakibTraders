@extends('backend.layouts.app')

@section('content')
    <div>
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">কেনার বিল: {{ $invoice->invoice_number }}</h3>
                <div class="block-options"><a href="{{ route('invoices.index') }}" class="btn btn-alt-secondary btn-sm">সব বিল দেখুন</a></div>
            </div>
            <div class="block-content">
                <div class="row mb-4">
                    <div class="col-md-4"><strong>কোম্পানি:</strong> {{ $invoice->company->name }}</div>
                    <div class="col-md-4"><strong>তারিখ:</strong> {{ $invoice->invoice_date->format('d-m-Y') }}</div>
                    <div class="col-md-4"><strong>অবস্থা:</strong> {{ ['paid' => 'পরিশোধিত', 'partial' => 'আংশিক পরিশোধিত', 'unpaid' => 'বকেয়া'][$invoice->status] ?? $invoice->status }}</div>
                    <div class="col-md-4">
                        <strong>কমিশন:</strong> {{ number_format($invoice->commission_amount, 2) }}
                        @if ($invoice->commission_basis === 'percentage')
                            ({{ rtrim(rtrim(number_format($invoice->commission_rate, 4, '.', ''), '0'), '.') }}%)
                        @else
                            <span>(নির্দিষ্ট অঙ্ক)</span>
                        @endif
                        <span>({{ $invoice->commission_type === 'instant' ? 'বিলে বাদ' : 'পরে পাব' }})</span>
                    </div>
                    <div class="col-md-4"><strong>পণ্যের মোট দাম:</strong> ৳ {{ number_format($invoice->gross_amount, 2) }}</div>
                    <div class="col-md-4"><strong>কোম্পানিকে মোট দিতে হবে:</strong> ৳ {{ number_format($invoice->net_payable, 2) }}</div>
                    <div class="col-md-4"><strong>দিয়েছি:</strong> ৳ {{ number_format($invoice->paid_amount, 2) }}</div>
                    <div class="col-md-4"><strong>এখনও বাকি:</strong> ৳ {{ number_format($invoice->due_amount, 2) }}</div>
                    @if ($invoice->commission_type === 'deferred')
                        <div class="col-md-4"><strong>এখনও কমিশন পাব:</strong> ৳ {{ number_format($commissionDue, 2) }}</div>
                    @endif
                </div>
                <h5>কেনা পণ্যের তালিকা</h5>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered">
                        <thead><tr><th>পণ্য</th><th>পরিমাণ</th><th>একক দাম</th><th>মোট দাম</th></tr></thead>
                        <tbody>
                            @foreach ($invoice->items as $item)
                                <tr><td>{{ $item->product->name }}</td><td>{{ $item->quantity }}</td><td>{{ number_format($item->unit_price, 2) }}</td><td>{{ number_format($item->line_total, 2) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ((float) $invoice->due_amount > 0)
                    <a href="{{ route('company-payments.index', ['company_id' => $invoice->company_id]) }}" class="btn btn-primary mb-4">কোম্পানির পেমেন্ট নিবন্ধন</a>
                    <p class="text-muted fs-sm">পরিশোধিত অর্থ নির্বাচিত তারিখ পর্যন্ত কোম্পানির পুরোনো বকেয়া বিলে আগে সমন্বয় হবে; নির্দিষ্ট করে শুধু এই বিলে নয়।</p>
                @endif
                @if ($invoice->commission_type === 'deferred' && $commissionDue > 0)
                    <a href="{{ route('commission-receipts.index', ['company_id' => $invoice->company_id]) }}" class="btn btn-alt-success mb-4">প্রাপ্ত কমিশন নিবন্ধন</a>
                @endif

                <div class="row">
                    <div class="col-lg-6">
                        <h5>এই বিলে সমন্বয় করা টাকা</h5>
                        <table class="table table-bordered">
                            <thead><tr><th>তারিখ</th><th>পদ্ধতি</th><th>টাকা</th><th>মন্তব্য</th></tr></thead>
                            <tbody>
                                @forelse ($invoice->payments as $payment)
                                    <tr><td>{{ $payment->payment_date->format('d-m-Y') }}</td><td>{{ ['Cash' => 'নগদ', 'Bank' => 'ব্যাংক', 'Mobile banking' => 'মোবাইল ব্যাংকিং', 'Cheque' => 'চেক'][$payment->payment_method] ?? $payment->payment_method }}</td><td>{{ number_format($payment->amount, 2) }}</td><td>{{ $payment->note ?: '—' }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="text-center">এখনও টাকা দেওয়া হয়নি।</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="col-lg-6">
                        <h5>এই বিলে পাওয়া কমিশন</h5>
                        <table class="table table-bordered">
                            <thead><tr><th>তারিখ</th><th>পদ্ধতি</th><th>টাকা</th><th>মন্তব্য</th></tr></thead>
                            <tbody>
                                @forelse ($invoice->commissionPayouts as $payout)
                                    <tr><td>{{ $payout->received_date->format('d-m-Y') }}</td><td>{{ ['Cash' => 'নগদ', 'Bank' => 'ব্যাংক', 'Mobile banking' => 'মোবাইল ব্যাংকিং', 'Cheque' => 'চেক'][$payout->payment_method] ?? ($payout->payment_method ?: '—') }}</td><td>{{ number_format($payout->amount, 2) }}</td><td>{{ $payout->note ?: '—' }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="text-center">পরে পাওয়ার কমিশন এখনও পাওয়া যায়নি।</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
