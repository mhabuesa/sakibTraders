@extends('backend.layouts.app')

@push('style')
    <style>
        .invoice-product-image { height: 140px; width: 100%; object-fit: contain; background: #f5f6f8; }
        .invoice-product-placeholder { height: 140px; background: #f5f6f8; color: #788493; }
        .invoice-product-name { min-height: 3em; overflow-wrap: anywhere; }
    </style>
@endpush

@section('content')
    <div class="">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">{{ isset($invoice) ? __('পণ্য কেনার বিল সম্পাদনা') : __('নতুন পণ্য কেনার বিল') }}</h3>
            <a href="{{ route('invoices.index') }}" class="btn btn-alt-secondary btn-sm">{{ __('সব বিল দেখুন') }}</a>
        </div>
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        @if ($companies->isEmpty())
            <div class="alert alert-warning">{{ __('বিল তৈরির আগে একটি কোম্পানি তৈরি করুন।') }}</div>
        @endif

        <div class="row">
            <div class="col-lg-7">
                <div class="block block-rounded">
                    <div class="block-header block-header-default"><h3 class="block-title">{{ __('পণ্য বেছে নিন') }}</h3></div>
                    <div class="block-content">
                        <div class="row">
                            <div class="col-sm-6 mb-3">
                                <label for="filter-group" class="form-label">{{ __('পণ্যের গ্রুপ') }}</label>
                                <select id="filter-group" class="form-select">
                                    <option value="">{{ __('সব গ্রুপ') }}</option>
                                    @foreach ($groups as $group)
                                        <option value="{{ $group->id }}">{{ $group->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6 mb-3">
                                <label for="product-search" class="form-label">{{ __('পণ্য খুঁজুন') }}</label>
                                <div class="input-group">
                                    <input type="search" id="product-search" class="form-control" placeholder="{{ __('পণ্যের নাম লিখুন') }}" maxlength="255">
                                    <button type="button" id="reset-product-filters" class="btn btn-info" aria-label="{{ __('খোঁজা মুছুন') }}" title="{{ __('খোঁজা মুছুন') }}"><i class="fa fa-undo" aria-hidden="true"></i></button>
                                </div>
                            </div>
                        </div>
                        <div id="product-message" role="status" aria-live="polite"></div>
                        <div id="product-list" class="row g-3"></div>
                        <nav id="product-pagination" class="mt-3" aria-label="{{ __('Product pages') }}"></nav>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                @include('backend.purchase-invoices.partials.invoice_info')
            </div>
        </div>
    </div>
@endsection

@push('footer_scripts')
    <script>
        $(function() {
            const productsUrl = @json(route('invoices.products'));
            const oldItems = @json($oldItems);
            const oldProducts = @json($oldProducts);
            const protectedCounts = @json($existingProductCounts ?? []);
            const canRemoveSavedItems = @js(auth()->user()->can('delete-records'));
            let nextIndex = 0;
            let request = null;
            let searchTimer = null;
            let currentProducts = [];
            let invoiceCompany = $('#company_id').val();

            function updateEmptyCart() {
                $('#empty-cart').toggle($('#items-table tbody tr').length === 0);
            }

            function updateTotals() {
                let total = 0;
                let itemsValid = $('#items-table tbody tr').length > 0;
                $('#items-table tbody tr').each(function() {
                    const inputs = $(this).find('input[type="number"]');
                    const quantity = inputs.eq(0)[0];
                    const price = inputs.eq(1)[0];
                    if (!quantity.validity.valid || !price.validity.valid) {
                        itemsValid = false;
                        return;
                    }
                    const lineAmount = Number(quantity.value) * Number(price.value);
                    total += Math.round((lineAmount + Number.EPSILON * lineAmount) * 100);
                });

                const basis = $('#commission_basis').val();
                const rateInput = $('#commission_rate')[0];
                rateInput.setCustomValidity('');
                const value = Number(rateInput.value);
                const validValue = rateInput.validity.valid && Number.isFinite(value);
                const commission = validValue
                    ? (basis === 'flat' ? Math.round(value * 100) : Math.round(total * value / 100))
                    : 0;
                const exceedsTotal = itemsValid && validValue && $('#commission_type').val() === 'instant' && commission > total;
                const error = exceedsTotal ? @js(__('বিলে বাদ দেওয়া কমিশন পণ্যের মোট দামের বেশি হতে পারে না।')) : '';
                rateInput.setCustomValidity(error);
                $('#commission-error').text(error);
                $('#invoice-total').text((total / 100).toFixed(2));
                $('#commission-total').text((commission / 100).toFixed(2));
                $('#commission-percentage').text(basis === 'percentage' && rateInput.value !== '' ? `(${rateInput.value}%)` : '');
                $('#invoice-grand-total').text((($('#commission_type').val() === 'instant' ? total - commission : total) / 100).toFixed(2));
            }

            function updateCommissionBasis() {
                const flat = $('#commission_basis').val() === 'flat';
                $('#commission-unit').text(flat ? '৳' : '%');
                $('#commission_rate').attr({ step: flat ? '0.01' : '0.0001', max: flat ? '999999999999.99' : '100' });
                updateTotals();
            }

            function addItem(product, quantity = '1', unitPrice = '', mergeExisting = true, savedItem = false) {
                const existing = $('#items-table tbody tr').filter(function() {
                    return String($(this).data('product-id')) === String(product.id);
                });
                if (mergeExisting && existing.length) {
                    const input = existing.find('input[type="number"]').first();
                    const thousandths = Math.round(Number(input.val()) * 1000);
                    if (!input[0].validity.valid || thousandths + 1000 > 999999999999) {
                        $('#cart-message').text(@js(__('আরও পণ্য যোগ করার আগে সঠিক পরিমাণ লিখুন।')));
                    } else {
                        input.val((thousandths + 1000) / 1000);
                        $('#cart-message').text('');
                        updateTotals();
                    }
                    input.trigger('focus');
                    return;
                }

                const index = nextIndex++;
                const row = $('<tr>').data('product-id', product.id);
                const productCell = $('<td>').text(product.name);
                productCell.append($('<input type="hidden">').attr('name', `items[${index}][product_id]`).val(product.id));
                row.append(productCell);
                row.append($('<td>').append($('<input type="number" min="0.001" max="999999999.999" step="0.001" required class="form-control">').attr('aria-label', @js(__('পরিমাণ'))).attr('name', `items[${index}][quantity]`).val(quantity)));
                row.append($('<td>').append($('<input type="number" min="0" max="999999999999.99" step="0.01" required class="form-control">').attr('aria-label', @js(__('একক দাম'))).attr('name', `items[${index}][unit_price]`).val(unitPrice)));
                const actionCell = $('<td>');
                if (!savedItem || canRemoveSavedItems) {
                    actionCell.append($('<button type="button" class="btn btn-sm btn-alt-danger remove-item">').text(@js(__('বাদ দিন'))));
                }
                row.append(actionCell);
                $('#items-table tbody').append(row);
                $('#cart-message').text('');
                updateEmptyCart();
                updateTotals();
            }

            function loadProducts(page = 1) {
                clearTimeout(searchTimer);
                if (request) request.abort();
                currentProducts = [];
                $('#product-list, #product-pagination').empty();
                if (!invoiceCompany) {
                    $('#product-message').removeClass('text-danger').text(@js(__('আগে বিলের জন্য কোম্পানি নির্বাচন করুন।')));
                    return;
                }
                $('#product-message').removeClass('text-danger').text(@js(__('পণ্যের তালিকা আনা হচ্ছে...')));
                request = $.ajax({
                    url: productsUrl,
                    data: { page: page, company_id: invoiceCompany, group_id: $('#filter-group').val(), search: $('#product-search').val().trim() },
                    dataType: 'json'
                }).done(function(result) {
                    currentProducts = result.data;
                    $('#product-message').text(result.total ? @js(__('Showing :from to :to of :total products')).replace(':from', result.from).replace(':to', result.to).replace(':total', result.total) : @js(__('কোনো পণ্য পাওয়া যায়নি।')));
                    result.data.forEach(function(product) {
                        const card = $('<div class="col-6 col-md-4 col-lg-3">');
                        const content = $('<div class="border rounded h-100 text-center overflow-hidden">');
                        const placeholder = $('<div class="invoice-product-placeholder d-flex align-items-center justify-content-center">').text(@js(__('ছবি নেই')));
                        if (product.image_url) {
                            const image = $('<img class="invoice-product-image" alt="">').attr('src', product.image_url);
                            image.on('error', function() { $(this).replaceWith(placeholder); });
                            content.append(image);
                        } else {
                            content.append(placeholder);
                        }
                        content.append($('<div class="invoice-product-name fw-semibold p-2">').text(product.name));
                        content.append($('<button type="button" class="btn btn-sm btn-primary mb-3 select-product">').text(@js(__('যোগ করুন'))).data('product-id', product.id));
                        $('#product-list').append(card.append(content));
                    });
                    if (result.last_page > 1) {
                        const list = $('<ul class="pagination flex-wrap mb-3">');
                        function pageButton(label, pageNumber, disabled, active) {
                            const item = $('<li class="page-item">').toggleClass('disabled', disabled).toggleClass('active', active);
                            const button = $('<button type="button" class="page-link">').text(label).prop('disabled', disabled).data('page', pageNumber);
                            if (active) button.attr('aria-current', 'page');
                            list.append(item.append(button));
                        }
                        pageButton(@js(__('আগের পৃষ্ঠা')), result.current_page - 1, result.current_page === 1, false);
                        const start = Math.max(1, Math.min(result.current_page - 2, result.last_page - 4));
                        const end = Math.min(result.last_page, start + 4);
                        for (let i = start; i <= end; i++) pageButton(i, i, false, i === result.current_page);
                        pageButton(@js(__('পরের পৃষ্ঠা')), result.current_page + 1, result.current_page === result.last_page, false);
                        $('#product-pagination').append(list);
                    }
                }).fail(function(xhr, status) {
                    if (status !== 'abort') {
                        currentProducts = [];
                        $('#product-message').addClass('text-danger').text(@js(__('পণ্য পাওয়া যায়নি। আবার চেষ্টা করুন।')));
                        $('#product-pagination').append($('<button type="button" class="btn btn-sm btn-alt-primary">').text(@js(__('আবার চেষ্টা করুন'))).on('click', function() { loadProducts(page); }));
                    }
                });
            }

            $('#filter-group').on('change', function() { loadProducts(); });
            $('#product-search').on('input', function() {
                clearTimeout(searchTimer);
                if (request) request.abort();
                currentProducts = [];
                $('#product-list, #product-pagination').empty();
                if (!invoiceCompany) {
                    $('#product-message').removeClass('text-danger').text(@js(__('আগে বিলের জন্য কোম্পানি নির্বাচন করুন।')));
                    return;
                }
                $('#product-message').removeClass('text-danger').text(@js(__('পণ্যের তালিকা আনা হচ্ছে...')));
                searchTimer = setTimeout(function() { loadProducts(); }, 300);
            });
            $('#reset-product-filters').on('click', function() {
                $('#filter-group, #product-search').val('');
                loadProducts();
            });
            $('#product-pagination').on('click', '.page-link', function() { loadProducts($(this).data('page')); });
            $('#product-list').on('click', '.select-product', function() {
                const id = $(this).data('product-id');
                const product = currentProducts.find(function(item) { return item.id === id; });
                if (!product) return;
                if (invoiceCompany && String(invoiceCompany) !== String(product.company_id)) {
                    $('#cart-message').text(@js(__('এই পণ্য অন্য কোম্পানির। আগে বিলের কোম্পানি পরিবর্তন করুন।')));
                    return;
                }
                addItem(product);
            });
            $('#company_id').on('change', function() {
                if ($('#items-table tbody tr').length && !window.confirm(@js(__('কোম্পানি বদলালে নির্বাচিত পণ্যগুলো তালিকা থেকে বাদ যাবে। এগোতে চান?')))) {
                    $(this).val(invoiceCompany);
                    return;
                }
                invoiceCompany = $(this).val();
                $('#items-table tbody').empty();
                $('#cart-message').text('');
                updateEmptyCart();
                updateTotals();
                loadProducts();
            });
            $('#items-table').on('click', '.remove-item', function() {
                $(this).closest('tr').remove();
                $('#cart-message').text('');
                updateEmptyCart();
                updateTotals();
            });
            $('#items-table').on('input change', 'input[type="number"]', updateTotals);
            $('#commission_basis').on('change', updateCommissionBasis);
            $('#commission_rate').on('input change', updateTotals);
            $('#commission_type').on('change', updateTotals);

            Object.values(oldItems).forEach(function(item) {
                if (!item || !item.product_id) return;
                const product = oldProducts[item.product_id];
                const savedItem = (protectedCounts[item.product_id] || 0) > 0;
                if (savedItem) protectedCounts[item.product_id]--;
                addItem({ id: item.product_id, name: product ? product.name : @js(__('পণ্যটি পাওয়া যাচ্ছে না')) }, item.quantity, item.unit_price, false, savedItem);
            });
            updateEmptyCart();
            updateCommissionBasis();
            loadProducts();
        });
    </script>
@endpush
