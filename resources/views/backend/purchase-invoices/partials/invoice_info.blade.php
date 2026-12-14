<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">কেনার বিলের তথ্য</h3>
    </div>
    <div class="block-content">
        <form method="POST" action="{{ isset($invoice) ? route('invoices.update', $invoice) : route('invoices.store') }}">
            @csrf
            <input type="hidden" name="_invoice_form" value="1">
            @isset($invoice)
                @method('PUT')
            @endisset
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="company_id" class="form-label">১. যে কোম্পানির পণ্য কিনেছেন</label>
                    @isset($invoice)
                        <input id="company_id" type="hidden" name="company_id" value="{{ $invoice->company_id }}">
                        <input type="text" class="form-control" value="{{ $invoice->company->name }}{{ $invoice->company->trashed() ? ' (মুছে ফেলা)' : '' }}" readonly>
                        <small class="text-muted">লেনদেনের ইতিহাসের নিরাপত্তায় কোম্পানি পরিবর্তন করা যায় না।</small>
                    @else
                    <select id="company_id" name="company_id" class="form-select" required>
                        <option value="">কোম্পানি নির্বাচন করুন</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected(old('company_id') == $company->id)>{{ $company->name }}
                            </option>
                        @endforeach
                    </select>
                    @endisset
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">বিল নম্বর</label>
                    <input name="invoice_number" value="{{ old('invoice_number', $invoice->invoice_number ?? '') }}" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">বিলের তারিখ</label>
                    <input type="date" name="invoice_date" value="{{ old('invoice_date', isset($invoice) ? $invoice->invoice_date->toDateString() : now()->toDateString()) }}"
                        class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="commission_basis" class="form-label">কমিশন কীভাবে হিসাব হবে</label>
                    <select id="commission_basis" name="commission_basis" class="form-select" required>
                        <option value="percentage" @selected(old('commission_basis', $invoice->commission_basis ?? 'percentage') === 'percentage')>শতাংশ (%)</option>
                        <option value="flat" @selected(old('commission_basis', $invoice->commission_basis ?? 'percentage') === 'flat')>নির্দিষ্ট টাকা</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="commission_rate" class="form-label">কমিশনের হার বা টাকার অঙ্ক</label>
                    <div class="input-group">
                        <input id="commission_rate" type="number" step="{{ old('commission_basis', $invoice->commission_basis ?? 'percentage') === 'flat' ? '0.01' : '0.0001' }}" min="0"
                            max="{{ old('commission_basis', $invoice->commission_basis ?? 'percentage') === 'flat' ? '999999999999.99' : '100' }}" name="commission_rate"
                            value="{{ old('commission_rate', isset($invoice) ? ($invoice->commission_basis === 'flat' ? $invoice->commission_amount : $invoice->commission_rate) : 0) }}" class="form-control" required>
                        <span id="commission-unit" class="input-group-text">{{ old('commission_basis', $invoice->commission_basis ?? 'percentage') === 'flat' ? '৳' : '%' }}</span>
                    </div>
                    <div id="commission-error" class="text-danger fs-sm" role="status"></div>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="commission_type" class="form-label">কমিশন প্রাপ্তির ধরন</label>
                    <select id="commission_type" name="commission_type" class="form-select" required>
                        <option value="instant" @selected(old('commission_type', $invoice->commission_type ?? 'instant') === 'instant')>বিলের সঙ্গে তাৎক্ষণিক সমন্বয়</option>
                        <option value="deferred" @selected(old('commission_type', $invoice->commission_type ?? 'instant') === 'deferred')>কোম্পানি থেকে পরবর্তী সময়ে প্রাপ্তি</option>
                    </select>
                    <small class="text-muted">তাৎক্ষণিক কমিশন বিল থেকে বাদ যাবে। পরবর্তী কমিশনের ক্ষেত্রে সম্পূর্ণ বিল পরিশোধযোগ্য এবং কমিশন পৃথক পাওনা হিসেবে থাকবে।</small>
                </div>
            </div>
            <h5>২. নির্বাচিত পণ্য ও দাম</h5>
            <div id="cart-message" class="text-danger mb-2" role="status" aria-live="polite"></div>
            <div class="table-responsive">
                <table class="table table-bordered" id="items-table">
                    <thead>
                        <tr>
                            <th>পণ্য</th>
                            <th>পরিমাণ</th>
                            <th>একক দাম</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <p id="empty-cart" class="text-muted">পাশের তালিকা থেকে পণ্য বেছে নিন।</p>
            <div class="my-2">
                <div class="d-flex border-top pt-2 justify-content-between">
                    <dt class="fw-bold">পণ্যের মোট দাম :</dt>
                    <dd class="fw-bold" id="invoice-total">0.00</dd>
                </div>
                <div class="d-flex border-top pt-2 justify-content-between">
                    <dt class="fw-bold">কমিশন <span id="commission-percentage"></span>:</dt>
                    <dd class="fw-bold" id="commission-total">0.00</dd>
                </div>
                <div class="d-flex border-top pt-2 justify-content-between">
                    <dt class="fw-bold">কোম্পানিকে মোট দিতে হবে :</dt>
                    <dd class="fw-bold" id="invoice-grand-total">0.00</dd>
                </div>
            </div>
            @isset($invoice)
                <div class="alert alert-info">
                    পূর্বে পরিশোধিত: ৳ {{ number_format($invoice->paid_amount, 2) }}।
                    পেমেন্ট ও কমিশন প্রাপ্তির ইতিহাস অপরিবর্তিত থাকবে। নতুন পেমেন্ট <a href="{{ route('company-payments.index', ['company_id' => $invoice->company_id]) }}">পেমেন্ট পৃষ্ঠায়</a> নিবন্ধন করুন।
                </div>
            @else
            <fieldset class="border rounded bg-body-light p-3 mb-3">
                <legend class="fs-6 fw-semibold float-none w-auto px-2 mb-1">৩. এখন টাকা দিলে লিখুন (ঐচ্ছিক)</legend>
                <p id="payment-help" class="text-muted fs-sm mb-3">এখন টাকা না দিলে ঘরটি ফাঁকা রাখুন। টাকা দিলে তারিখ ও পদ্ধতি লিখুন।</p>
                <div class="row">
                    <div class="col-12 mb-3">
                        <label for="initial_paid_amount" class="form-label">এখন কত টাকা দিয়েছেন</label>
                        <div class="input-group">
                            <span class="input-group-text">৳</span>
                            <input id="initial_paid_amount" type="number" step="0.01" min="0.01" name="initial_paid_amount"
                                value="{{ old('initial_paid_amount') }}" class="form-control" aria-describedby="payment-help">
                        </div>
                    </div>
                    <div class="col-12 mb-3">
                        <label for="initial_payment_date" class="form-label">টাকা দেওয়ার তারিখ</label>
                        <input id="initial_payment_date" type="date" name="initial_payment_date"
                            value="{{ old('initial_payment_date', now()->toDateString()) }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <label for="initial_payment_method" class="form-label">কীভাবে দিয়েছেন</label>
                        <select id="initial_payment_method" name="initial_payment_method" class="form-select">
                            <option value="">পদ্ধতি নির্বাচন করুন</option>
                            @foreach (['Cash' => 'নগদ', 'Bank' => 'ব্যাংক', 'Mobile banking' => 'মোবাইল ব্যাংকিং', 'Cheque' => 'চেক'] as $method => $label)
                                <option value="{{ $method }}" @selected(old('initial_payment_method') === $method)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </fieldset>
            @endisset
            <button class="btn btn-primary mb-3" @disabled($companies->isEmpty())>{{ isset($invoice) ? 'পরিবর্তন সংরক্ষণ করুন' : 'বিল সংরক্ষণ করুন' }}</button>
            <a href="{{ route('invoices.index') }}" class="btn btn-alt-secondary mb-3">বাতিল</a>
        </form>
    </div>
</div>
