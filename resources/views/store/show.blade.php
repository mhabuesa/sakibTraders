@extends('store.layout')

@section('title', $product->name)

@section('content')
    <section class="shell section-space">
        <a href="{{ route('store.index') }}" class="text-link">← {{ __('store.back_shop') }}</a>
        <div class="mt-7 grid gap-10 lg:grid-cols-2 lg:gap-16">
            <div class="detail-image">
                <img src="{{ asset($product->image ?: 'images/preview.png') }}" alt="{{ $product->name }}">
            </div>
            <div>
                <span class="eyebrow">{{ $product->group?->name ?? __('store.group') }}</span>
                <h1 class="detail-title">{{ $product->name }}</h1>
                <p class="mt-3 text-lg text-muted">{{ __('store.company') }}: {{ $product->company?->name ?? __('store.not_available') }}</p>
                <p class="info-note my-7">{{ __('store.product_note') }}</p>
                <form data-add-order data-id="{{ $product->id }}" data-name="{{ $product->name }}">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="field-label">{{ __('store.pack') }}<input name="pack" maxlength="100" placeholder="{{ __('store.pack_placeholder') }}"></label>
                        <label class="field-label">{{ __('store.quantity') }}<input name="quantity" type="number" min="1" max="9999" step="1" value="1" required></label>
                    </div>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <button class="button button-green" type="submit"><span class="button-label">{{ __('store.add_order') }}</span><span class="button-icon" aria-hidden="true">+</span></button>
                        <a class="button button-soft" href="https://wa.me/8801728689080?text={{ rawurlencode($product->name) }}" target="_blank" rel="noopener noreferrer" data-direct-order><span class="button-label">{{ __('store.whatsapp_order') }}</span><span class="button-icon" aria-hidden="true">↗</span></a>
                    </div>
                    <p class="mt-3 text-sm text-green-700" role="status" data-added-message></p>
                </form>
                <div class="mt-10 border-t border-stone-200 pt-7"><h2 class="text-xl font-bold">{{ __('store.usage_title') }}</h2><p class="mt-3 leading-7 text-muted">{{ __('store.usage_desc') }}</p></div>
            </div>
        </div>
        <div class="calculator mt-12" data-calculator>
            <div><span class="eyebrow">{{ __('store.advisory') }}</span><h2 class="mt-2 text-2xl font-bold">{{ __('store.calculator_title') }}</h2><p class="mt-3 max-w-xl leading-7 text-muted">{{ __('store.calculator_desc') }}</p></div>
            <form class="grid gap-4 sm:grid-cols-2" data-calculator-form>
                <label class="field-label">{{ __('store.rate') }}<input name="rate" type="number" min="0.000001" step="any" required></label>
                <label class="field-label">{{ __('store.water') }}<input name="water" type="number" min="0.000001" step="any" required></label>
                <button class="button button-green sm:col-span-2" type="submit"><span class="button-label">{{ __('store.calculate') }}</span></button>
                <p class="font-semibold sm:col-span-2" role="status" data-calculator-result></p>
            </form>
        </div>
        @if($related->isNotEmpty())
            <div class="mt-20"><h2 class="mb-7 text-3xl font-bold">{{ __('store.related') }}</h2><div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">@foreach($related as $relatedProduct)@include('store.partials.product-card', ['product' => $relatedProduct])@endforeach</div></div>
        @endif
    </section>
@endsection
