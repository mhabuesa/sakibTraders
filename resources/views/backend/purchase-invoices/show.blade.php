@extends('backend.layouts.app')

@section('content')
    <div>
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">{{ __('বিল নম্বর') }}: {{ $invoice->invoice_number }}</h3>
                <div class="block-options"><a href="{{ route('invoices.index') }}" class="btn btn-alt-secondary btn-sm">{{ __('সব বিল দেখুন') }}</a></div>
            </div>
            <div class="block-content">
                <div class="row mb-4">
                    <div class="col-md-4"><strong>{{ __('কোম্পানি:') }}</strong> {{ $invoice->company->name }}</div>
                    <div class="col-md-4"><strong>{{ __('তারিখ:') }}</strong> {{ $invoice->invoice_date->format('d-m-Y') }}</div>
                    <div class="col-md-4"><strong>{{ __('অবস্থা:') }}</strong> {{ in_array($invoice->status, ['paid', 'partial', 'unpaid'], true) ? __('invoices.'.$invoice->status) : $invoice->status }}</div>
                    <div class="col-md-4">
                        <strong>{{ __('কমিশন:') }}</strong> {{ number_format((int) ($invoice->commission_amount)) }}
                        @if ($invoice->commission_basis === 'percentage')
                            ({{ (int) $invoice->commission_rate }}%)
                        @else
                            <span>({{ __('নির্দিষ্ট অঙ্ক') }})</span>
                        @endif
                        <span>({{ __('invoices.'.$invoice->commission_type) }})</span>
                    </div>
                    <div class="col-md-4"><strong>{{ __('পণ্যের মোট দাম:') }}</strong> ৳ {{ number_format((int) ($invoice->gross_amount)) }}</div>
                    <div class="col-md-4"><strong>{{ __('কোম্পানিকে মোট দিতে হবে:') }}</strong> ৳ {{ number_format((int) ($invoice->net_payable)) }}</div>
                    <div class="col-md-4"><strong>{{ __('দিয়েছি:') }}</strong> ৳ {{ number_format((int) ($invoice->paid_amount)) }}</div>
                    <div class="col-md-4"><strong>{{ __('এখনও বাকি:') }}</strong> ৳ {{ number_format((int) ($invoice->due_amount)) }}</div>
                    @if ($invoice->commission_type === 'deferred')
                        <div class="col-md-4"><strong>{{ __('এখনও কমিশন পাব:') }}</strong> ৳ {{ number_format((int) ($commissionDue)) }}</div>
                    @endif
                </div>
                <h5>{{ __('কেনা পণ্যের তালিকা') }}</h5>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered">
                        <thead><tr><th>{{ __('পণ্য') }}</th><th>{{ __('পরিমাণ') }}</th><th>{{ __('একক দাম') }}</th><th>{{ __('মোট দাম') }}</th></tr></thead>
                        <tbody>
                            @foreach ($invoice->items as $item)
                                <tr><td>{{ $item->product->name }}</td><td>{{ (int) $item->quantity }}</td><td>{{ number_format((int) ($item->unit_price)) }}</td><td>{{ number_format((int) ($item->line_total)) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ((float) $invoice->due_amount > 0)
                    <a href="{{ route('company-payments.index', ['company_id' => $invoice->company_id]) }}" class="btn btn-primary mb-4">{{ __('কোম্পানির পেমেন্ট নিবন্ধন') }}</a>
                    <p class="text-muted fs-sm">{{ __('পরিশোধিত অর্থ নির্বাচিত তারিখ পর্যন্ত কোম্পানির পুরোনো বকেয়া বিলে আগে সমন্বয় হবে; নির্দিষ্ট করে শুধু এই বিলে নয়।') }}</p>
                @endif
                @if ($invoice->commission_type === 'deferred' && $commissionDue > 0)
                    <a href="{{ route('commission-receipts.index', ['company_id' => $invoice->company_id]) }}" class="btn btn-alt-success mb-4">{{ __('প্রাপ্ত কমিশন নিবন্ধন') }}</a>
                @endif

                <div class="row">
                    <div class="col-lg-6">
                        <h5>{{ __('এই বিলে সমন্বয় করা টাকা') }}</h5>
                        <table class="table table-bordered">
                            <thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('পদ্ধতি') }}</th><th>{{ __('টাকা') }}</th><th>{{ __('মন্তব্য') }}</th></tr></thead>
                            <tbody>
                                @forelse ($invoice->payments as $payment)
                                    <tr><td>{{ $payment->payment_date->format('d-m-Y') }}</td><td>{{ ['Cash' => __('নগদ'), 'Bank' => __('ব্যাংক'), 'Mobile banking' => __('মোবাইল ব্যাংকিং'), 'Cheque' => __('চেক')][$payment->payment_method] ?? $payment->payment_method }}</td><td>{{ number_format((int) ($payment->amount)) }}</td><td>{{ $payment->note ?: '—' }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="text-center">{{ __('এখনও টাকা দেওয়া হয়নি।') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="col-lg-6">
                        <h5>{{ __('এই বিলে পাওয়া কমিশন') }}</h5>
                        <table class="table table-bordered">
                            <thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('পদ্ধতি') }}</th><th>{{ __('টাকা') }}</th><th>{{ __('মন্তব্য') }}</th></tr></thead>
                            <tbody>
                                @forelse ($invoice->commissionPayouts as $payout)
                                    <tr><td>{{ $payout->received_date->format('d-m-Y') }}</td><td>{{ ['Cash' => __('নগদ'), 'Bank' => __('ব্যাংক'), 'Mobile banking' => __('মোবাইল ব্যাংকিং'), 'Cheque' => __('চেক')][$payout->payment_method] ?? ($payout->payment_method ?: '—') }}</td><td>{{ number_format((int) ($payout->amount)) }}</td><td>{{ $payout->note ?: '—' }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="text-center">{{ __('পরে পাওয়ার কমিশন এখনও পাওয়া যায়নি।') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
