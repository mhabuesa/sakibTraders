<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">Invoice Section</h3>
    </div>
    <div class="block-content">
        <form method="POST" action="{{ route('invoices.store') }}">
            @csrf
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="company_id" class="form-label">Invoice company</label>
                    <select id="company_id" name="company_id" class="form-select" required>
                        <option value="">Select company</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected(old('company_id') == $company->id)>{{ $company->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Invoice number</label>
                    <input name="invoice_number" value="{{ old('invoice_number') }}" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Invoice date</label>
                    <input type="date" name="invoice_date" value="{{ old('invoice_date', now()->toDateString()) }}"
                        class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="commission_basis" class="form-label">Commission calculation</label>
                    <select id="commission_basis" name="commission_basis" class="form-select" required>
                        <option value="percentage" @selected(old('commission_basis', 'percentage') === 'percentage')>Percentage</option>
                        <option value="flat" @selected(old('commission_basis') === 'flat')>Flat</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="commission_rate" class="form-label">Commission value</label>
                    <div class="input-group">
                        <input id="commission_rate" type="number" step="{{ old('commission_basis') === 'flat' ? '0.01' : '0.0001' }}" min="0"
                            max="{{ old('commission_basis') === 'flat' ? '999999999999.99' : '100' }}" name="commission_rate"
                            value="{{ old('commission_rate', 0) }}" class="form-control" required>
                        <span id="commission-unit" class="input-group-text">{{ old('commission_basis') === 'flat' ? '৳' : '%' }}</span>
                    </div>
                    <div id="commission-error" class="text-danger fs-sm" role="status"></div>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="commission_type" class="form-label">Commission timing</label>
                    <select id="commission_type" name="commission_type" class="form-select" required>
                        <option value="instant" @selected(old('commission_type') === 'instant')>Instant (discount on invoice)</option>
                        <option value="deferred" @selected(old('commission_type') === 'deferred')>Deferred (year-end receivable)</option>
                    </select>
                </div>
            </div>
            <h5>Selected Products</h5>
            <div id="cart-message" class="text-danger mb-2" role="status" aria-live="polite"></div>
            <div class="table-responsive">
                <table class="table table-bordered" id="items-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>price</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <p id="empty-cart" class="text-muted">No products selected.</p>
            <div class="my-2">
                <div class="d-flex border-top pt-2 justify-content-between">
                    <dt class="fw-bold">Total :</dt>
                    <dd class="fw-bold" id="invoice-total">0.00</dd>
                </div>
                <div class="d-flex border-top pt-2 justify-content-between">
                    <dt class="fw-bold">Commission <span id="commission-percentage"></span>:</dt>
                    <dd class="fw-bold" id="commission-total">0.00</dd>
                </div>
                <div class="d-flex border-top pt-2 justify-content-between">
                    <dt class="fw-bold">Grand Total :</dt>
                    <dd class="fw-bold" id="invoice-grand-total">0.00</dd>
                </div>
            </div>
            <fieldset class="border rounded bg-body-light p-3 mb-3">
                <legend class="fs-6 fw-semibold float-none w-auto px-2 mb-1">Initial payment (optional)</legend>
                <p id="payment-help" class="text-muted fs-sm mb-3">Leave the amount empty if no payment is made now. If paying, enter the date and method.</p>
                <div class="row">
                    <div class="col-12 mb-3">
                        <label for="initial_paid_amount" class="form-label">Paid at creation</label>
                        <div class="input-group">
                            <span class="input-group-text">৳</span>
                            <input id="initial_paid_amount" type="number" step="0.01" min="0.01" name="initial_paid_amount"
                                value="{{ old('initial_paid_amount') }}" class="form-control" aria-describedby="payment-help">
                        </div>
                    </div>
                    <div class="col-12 mb-3">
                        <label for="initial_payment_date" class="form-label">Initial payment date</label>
                        <input id="initial_payment_date" type="date" name="initial_payment_date"
                            value="{{ old('initial_payment_date', now()->toDateString()) }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <label for="initial_payment_method" class="form-label">Initial payment method</label>
                        <select id="initial_payment_method" name="initial_payment_method" class="form-select">
                            <option value="">Select payment method</option>
                            @foreach (['Cash', 'Bank', 'Mobile banking', 'Cheque'] as $method)
                                <option @selected(old('initial_payment_method') === $method)>{{ $method }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </fieldset>
            <button class="btn btn-primary mb-3" @disabled($companies->isEmpty())>Save Invoice</button>
            <a href="{{ route('invoices.index') }}" class="btn btn-alt-secondary mb-3">Cancel</a>
        </form>
    </div>
</div>
