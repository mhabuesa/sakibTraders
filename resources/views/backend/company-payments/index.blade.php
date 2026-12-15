@extends('backend.layouts.app')
@section('title', __('navigation.payments'))
@section('content')
    <div>
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h3 class="mb-0">{{ __('কোম্পানি পেমেন্ট ও প্রতিবেদন') }}</h3>
            <a href="{{ route('company-reports.index') }}" class="btn btn-alt-secondary btn-sm">{{ __('কোম্পানির হিসাব') }}</a>
        </div>
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <div class="row">
            <div class="col-xl-4">
                <div class="block block-rounded">
                    <div class="block-header block-header-default"><h3 class="block-title">{{ __('পেমেন্ট নিবন্ধন') }}</h3></div>
                    <div class="block-content">
                        <form method="POST" action="{{ route('company-payments.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="company_id" class="form-label">{{ __('১. কোম্পানি নির্বাচন করুন') }}</label>
                                <select id="company_id" name="company_id" class="form-select" required>
                                    <option value="">{{ __('কোম্পানি নির্বাচন করুন') }}</option>
                                    @foreach ($companies as $company)
                                        <option value="{{ $company->id }}" @selected($selectedCompany == $company->id)>{{ $company->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="alert alert-info py-2" role="status" aria-live="polite">
                                {{ __('নির্বাচিত তারিখের বিলগুলোর বর্তমান পরিশোধযোগ্য বকেয়া:') }}
                                <strong id="company-due">{{ __('কোম্পানি ও তারিখ নির্বাচন করুন') }}</strong>
                            </div>
                            <p class="text-muted fs-sm">{{ __('কোম্পানিকে নগদ, ব্যাংক বা অন্য মাধ্যমে অর্থ পরিশোধের পর এখানে তথ্য সংরক্ষণ করুন। এই ব্যবস্থা থেকে অর্থ পাঠানো হয় না। নির্বাচিত তারিখ পর্যন্ত বিলের মধ্যে পুরোনো বকেয়া আগে সমন্বয় হবে। পরে নথিভুক্ত পেমেন্টও বর্তমান বকেয়া থেকে বাদ থাকে।') }}</p>
                            <div class="mb-3">
                                <label for="amount" class="form-label">{{ __('২. পরিশোধিত টাকার পরিমাণ') }}</label>
                                <div class="input-group"><span class="input-group-text">৳</span><input id="amount" type="number" name="amount" min="0.01" max="999999999999.99" step="0.01" value="{{ old('amount') }}" class="form-control" required></div>
                                <button id="use-due" type="button" class="btn btn-alt-primary btn-sm mt-2" disabled>{{ __('সম্পূর্ণ পরিশোধযোগ্য বকেয়া বসান') }}</button>
                            </div>
                            <div class="mb-3">
                                <label for="payment_date" class="form-label">{{ __('৩. পরিশোধের তারিখ') }}</label>
                                <input id="payment_date" type="date" name="payment_date" value="{{ old('payment_date', now()->toDateString()) }}" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label for="payment_method" class="form-label">{{ __('৪. পরিশোধের মাধ্যম') }}</label>
                                <select id="payment_method" name="payment_method" class="form-select" required>
                                    <option value="">{{ __('পদ্ধতি নির্বাচন করুন') }}</option>
                                    @foreach (['Cash' => __('নগদ'), 'Bank' => __('ব্যাংক'), 'Mobile banking' => __('মোবাইল ব্যাংকিং'), 'Cheque' => __('চেক')] as $method => $label)
                                        <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ __($label) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="note" class="form-label">{{ __('মন্তব্য (ঐচ্ছিক)') }}</label>
                                <textarea id="note" name="note" maxlength="2000" rows="2" class="form-control">{{ old('note') }}</textarea>
                            </div>
                            <button class="btn btn-primary mb-3" @disabled($companies->isEmpty())>{{ __('পেমেন্টের তথ্য সংরক্ষণ করুন') }}</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-xl-8">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">{{ __('পেমেন্ট প্রতিবেদন') }}</h3>
                    </div>
                    <div class="block-content">
                        <form method="GET" action="{{ route('company-payments.index') }}" class="row g-2 mb-3">
                            <div class="col-md-4">
                                <label for="history_company" class="form-label">{{ __('কোম্পানি') }}</label>
                                <select id="history_company" name="company_id" class="form-select">
                                    <option value="">{{ __('সব কোম্পানি') }}</option>
                                    @foreach ($historyCompanies as $company)
                                        <option value="{{ $company->id }}" @selected($historyCompany == $company->id)>{{ $company->name }}{{ $company->trashed() ? __(' (মুছে ফেলা)') : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="from" class="form-label">{{ __('শুরুর তারিখ') }}</label>
                                <input id="from" type="date" name="from" value="{{ request('from') }}" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label for="to" class="form-label">{{ __('শেষের তারিখ') }}</label>
                                <input id="to" type="date" name="to" value="{{ request('to') }}" class="form-control">
                            </div>
                            <div class="col-md-2 d-flex align-items-end gap-1">
                                <button class="btn btn-primary">{{ __('দেখুন') }}</button>
                                <a href="{{ route('company-payments.index') }}" class="btn btn-alt-secondary">{{ __('সব') }}</a>
                            </div>
                        </form>
                        <p class="alert alert-info py-2">{{ __('নির্বাচিত কোম্পানি ও সময়ের মোট পরিশোধ:') }} <strong>৳ {{ number_format($totalPaid, 2) }}</strong></p>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('কোম্পানি') }}</th><th>{{ __('পদ্ধতি') }}</th><th>{{ __('টাকার পরিমাণ') }}</th><th>{{ __('কোন বিলে সমন্বয় হয়েছে') }}</th></tr></thead>
                                <tbody>
                                    @forelse ($payments as $payment)
                                        <tr>
                                            <td>{{ $payment->payment_date->format('d-M-Y') }}</td>
                                            <td>{{ $payment->company->name }}{{ $payment->company->trashed() ? __(' (মুছে ফেলা)') : '' }}</td>
                                            <td>{{ ['Cash' => __('নগদ'), 'Bank' => __('ব্যাংক'), 'Mobile banking' => __('মোবাইল ব্যাংকিং'), 'Cheque' => __('চেক')][$payment->payment_method] ?? $payment->payment_method }}</td>
                                            <td>{{ number_format($payment->visible_amount, 2) }}</td>
                                            <td>
                                                <details>
                                                    <summary>{{ __('বিস্তারিত দেখুন') }}</summary>
                                                    @if ($payment->note)<p class="mb-1">{{ $payment->note }}</p>@endif
                                                    @foreach ($payment->activeAllocations as $allocation)
                                                        <div><a href="{{ route('invoices.show', $allocation->invoice) }}">{{ $allocation->invoice->invoice_number }}</a>: {{ number_format($allocation->amount, 2) }}</div>
                                                    @endforeach
                                                </details>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center">{{ __('নির্বাচিত শর্তে কোনো পেমেন্ট পাওয়া যায়নি।') }}</td></tr>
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
            let request = null;
            let available = null;
            function showDue() {
                if (request) request.abort();
                available = null;
                $('#use-due').prop('disabled', true);
                const company = $('#company_id').val();
                const date = $('#payment_date').val();
                if (!company || !date) {
                    $('#company-due').text(@js(__('কোম্পানি ও তারিখ নির্বাচন করুন')));
                    return;
                }
                $('#company-due').text(@js(__('হিসাব সংগ্রহ করা হচ্ছে...')));
                request = $.ajax({
                    url: @json(route('company-payments.available')),
                    data: { company_id: company, payment_date: date },
                    dataType: 'json'
                }).done(function(result) {
                    available = result.amount;
                    $('#company-due').text('৳ ' + Number(available).toLocaleString(@json(app()->getLocale() === 'bn' ? 'bn-BD' : 'en-US'), { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                    $('#use-due').prop('disabled', Number(available) <= 0);
                }).fail(function(xhr, status) {
                    if (status !== 'abort') {
                        $('#company-due').text(@js(__('বকেয়ার তথ্য পাওয়া যায়নি। আবার চেষ্টা করতে কোম্পানি বা তারিখ পরিবর্তন করুন।')));
                    }
                });
            }
            $('#company_id, #payment_date').on('change', showDue);
            $('#use-due').on('click', function() {
                if (available !== null) $('#amount').val(available).trigger('input');
            });
            showDue();
        });
    </script>
@endpush
