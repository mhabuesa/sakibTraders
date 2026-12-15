@extends('backend.layouts.app')

@section('title', __('Product Details'))

@section('content')
    <div>
        <div class="block block-rounded">
            <div class="block-header d-flex align-items-center">
                <h3 class="block-title">{{ __('Product Details') }}</h3>
                <div class="block-options">
                    <a href="{{ route('products.index') }}" class="btn btn-alt-secondary btn-sm">{{ __('Back to Products') }}</a>
                </div>
            </div>
            <div class="block-content">
                <div class="row align-items-start mb-4">
                    <div class="col-md-4 col-lg-3 text-center mb-3">
                        @if ($product->image)
                            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}"
                                class="img-fluid rounded border" style="max-height: 260px; object-fit: contain;">
                        @else
                            <div class="border rounded bg-body-light p-5 text-muted">{{ __('No product image') }}</div>
                        @endif
                    </div>
                    <div class="col-md-8 col-lg-9">
                        <h2 class="h3 mb-3">{{ $product->name }}</h2>
                        <dl class="row mb-0">
                            <dt class="col-sm-4">{{ __('Product ID') }}</dt>
                            <dd class="col-sm-8">{{ $product->id }}</dd>
                            <dt class="col-sm-4">{{ __('Company') }}</dt>
                            <dd class="col-sm-8">{{ $product->company->name ?? 'N/A' }}</dd>
                            <dt class="col-sm-4">{{ __('Group') }}</dt>
                            <dd class="col-sm-8">{{ $product->group->name ?? 'N/A' }}</dd>
                            <dt class="col-sm-4">{{ __('Created') }}</dt>
                            <dd class="col-sm-8">{{ $product->created_at?->format('d-M-Y h:i A') ?? 'N/A' }}</dd>
                            <dt class="col-sm-4">{{ __('Last updated') }}</dt>
                            <dd class="col-sm-8">{{ $product->updated_at?->format('d-M-Y h:i A') ?? 'N/A' }}</dd>
                        </dl>
                    </div>
                </div>

                <div class="row items-push mb-4">
                    <div class="col-md-4">
                        <div class="block block-rounded bg-body-light mb-0">
                            <div class="block-content">
                                <div class="fs-sm text-muted">{{ __('Purchase invoices') }}</div>
                                <div class="fs-3 fw-bold">{{ $purchaseSummary['invoice_count'] }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="block block-rounded bg-body-light mb-0">
                            <div class="block-content">
                                <div class="fs-sm text-muted">{{ __('Total purchased quantity') }}</div>
                                <div class="fs-3 fw-bold">{{ $purchaseSummary['quantity'] }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="block block-rounded bg-body-light mb-0">
                            <div class="block-content">
                                <div class="fs-sm text-muted">{{ __('Total purchase value') }}</div>
                                <div class="fs-3 fw-bold">{{ number_format((float) $purchaseSummary['total'], 2) }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <h4 class="h5">{{ __('Purchase history') }}</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>{{ __('Invoice') }}</th>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Quantity') }}</th>
                                <th>{{ __('Unit price') }}</th>
                                <th>{{ __('Line total') }}</th>
                                <th>{{ __('Commission type') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($purchaseItems as $item)
                                <tr>
                                    <td>
                                        @if ($item->invoice)
                                            <a href="{{ route('invoices.show', $item->invoice) }}">
                                                {{ $item->invoice->invoice_number }}
                                            </a>
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td>{{ $item->invoice?->invoice_date?->format('d-M-Y') ?? 'N/A' }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>{{ number_format((float) $item->unit_price, 2) }}</td>
                                    <td>{{ number_format((float) $item->line_total, 2) }}</td>
                                    <td>{{ ucfirst($item->invoice?->commission_type ?? 'N/A') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center">{{ __('No purchase history for this product.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
