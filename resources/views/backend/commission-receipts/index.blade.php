@extends('backend.layouts.app')
@section('title', 'কমিশন প্রাপ্তি')
@section('content')
    <div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h3 class="mb-1">কোম্পানি থেকে কমিশন প্রাপ্তি</h3>
                <p class="text-muted mb-0">বিলের পরে প্রাপ্য কমিশন গ্রহণের তথ্য এখানে সংরক্ষণ করুন।</p>
            </div>
            <a href="{{ route('company-reports.index') }}" class="btn btn-alt-secondary btn-sm">কোম্পানির হিসাব দেখুন</a>
        </div>
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <div class="row">
            <div class="col-xl-4">
                <div class="block block-rounded">
                    <div class="block-header block-header-default"><h3 class="block-title">প্রাপ্ত কমিশন নিবন্ধন</h3></div>
                    <div class="block-content">
                        <form method="POST" action="{{ route('commission-receipts.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="company_id" class="form-label">১. কোম্পানি নির্বাচন করুন</label>
                                <select id="company_id" name="company_id" class="form-select" required>
                                    <option value="">কোম্পানি নির্বাচন করুন</option>
                                    @foreach ($companies as $company)
                                        <option value="{{ $company->id }}" @selected($selectedCompany == $company->id)>{{ $company->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="received_date" class="form-label">২. কমিশন প্রাপ্তির তারিখ</label>
                                <input id="received_date" type="date" name="received_date" value="{{ old('received_date', now()->toDateString()) }}" class="form-control" required>
                            </div>
                            <div class="alert alert-info py-2" role="status" aria-live="polite">
                                <div>নির্বাচিত তারিখের বিলগুলোতে বর্তমানে নিবন্ধনযোগ্য কমিশন: <strong id="available-amount">কোম্পানি ও তারিখ নির্বাচন করুন</strong></div>
                                <div id="available-detail" class="fs-sm"></div>
                            </div>
                            <p class="text-muted fs-sm">কোম্পানি থেকে অর্থ গ্রহণের পর এখানে নিবন্ধন করুন। নির্বাচিত তারিখ পর্যন্ত পুরোনো বিলের বকেয়া কমিশনে আগে সমন্বয় হবে। ইতোমধ্যে নিবন্ধিত প্রাপ্তি, ভবিষ্যৎ তারিখের হলেও, আবার নিবন্ধন করা যাবে না। বিলে তাৎক্ষণিক সমন্বিত কমিশন এখানে নিবন্ধনের প্রয়োজন নেই।</p>
                            <div class="mb-3">
                                <label for="amount" class="form-label">৩. প্রাপ্ত টাকার পরিমাণ</label>
                                <div class="input-group">
                                    <span class="input-group-text">৳</span>
                                    <input id="amount" type="number" name="amount" min="0.01" max="999999999999.99" step="0.01" value="{{ old('amount') }}" class="form-control" required>
                                </div>
                                <button id="use-available" type="button" class="btn btn-alt-primary btn-sm mt-2" disabled>সম্পূর্ণ নিবন্ধনযোগ্য অঙ্ক বসান</button>
                            </div>
                            <div class="mb-3">
                                <label for="payment_method" class="form-label">প্রাপ্তির মাধ্যম (ঐচ্ছিক)</label>
                                <select id="payment_method" name="payment_method" class="form-select">
                                    <option value="">পদ্ধতি নির্বাচন করুন</option>
                                    @foreach (['Cash' => 'নগদ', 'Bank' => 'ব্যাংক', 'Mobile banking' => 'মোবাইল ব্যাংকিং', 'Cheque' => 'চেক'] as $method => $label)
                                        <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="note" class="form-label">মন্তব্য (ঐচ্ছিক)</label>
                                <textarea id="note" name="note" maxlength="2000" rows="2" class="form-control">{{ old('note') }}</textarea>
                            </div>
                            <button class="btn btn-primary mb-3" @disabled($companies->isEmpty())>কমিশন প্রাপ্তির তথ্য সংরক্ষণ করুন</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-xl-8">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">কমিশন প্রাপ্তির তালিকা{{ $historyCompany ? ' (নির্বাচিত কোম্পানি)' : '' }}</h3>
                        @if ($historyCompany)<a href="{{ route('commission-receipts.index') }}" class="btn btn-sm btn-alt-secondary">সব দেখুন</a>@endif
                    </div>
                    <div class="block-content">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead><tr><th>তারিখ</th><th>কোম্পানি</th><th>পদ্ধতি</th><th>পেয়েছেন</th><th>কোন বিলে সমন্বয় হয়েছে</th></tr></thead>
                                <tbody>
                                    @forelse ($receipts as $receipt)
                                        <tr>
                                            <td>{{ $receipt->received_date->format('d-M-Y') }}</td>
                                            <td>{{ $receipt->company->name }}{{ $receipt->company->trashed() ? ' (মুছে ফেলা)' : '' }}</td>
                                            <td>{{ ['Cash' => 'নগদ', 'Bank' => 'ব্যাংক', 'Mobile banking' => 'মোবাইল ব্যাংকিং', 'Cheque' => 'চেক'][$receipt->payment_method] ?? ($receipt->payment_method ?: '—') }}</td>
                                            <td>{{ number_format($receipt->amount, 2) }}</td>
                                            <td><details><summary>বিস্তারিত দেখুন</summary>
                                                @if ($receipt->note)<p class="mb-1">{{ $receipt->note }}</p>@endif
                                                @foreach ($receipt->allocations as $allocation)
                                                    <div><a href="{{ route('invoices.show', $allocation->invoice) }}">{{ $allocation->invoice->invoice_number }}</a>: {{ number_format($allocation->amount, 2) }}</div>
                                                @endforeach
                                            </details></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center">কমিশন পাওয়ার কোনো হিসাব নেই।</td></tr>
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
                    $('#available-amount').text('কোম্পানি ও তারিখ নির্বাচন করুন');
                    return;
                }
                $('#available-amount').text('হিসাব দেখা হচ্ছে...');
                request = $.ajax({
                    url: @json(route('commission-receipts.available')),
                    data: { company_id: company, received_date: date },
                    dataType: 'json'
                }).done(function(result) {
                    available = result.amount;
                    $('#available-amount').text('৳ ' + Number(available).toLocaleString('bn-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                    $('#available-detail').text(`${result.invoice_count}টি বিলে পাওনা রয়েছে`);
                    $('#use-available').prop('disabled', Number(available) <= 0);
                }).fail(function(xhr, status) {
                    if (status !== 'abort') {
                        $('#available-amount').text('হিসাব পাওয়া যায়নি। আবার চেষ্টা করতে কোম্পানি বা তারিখ বদলান।');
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
