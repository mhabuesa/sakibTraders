<article class="product-card reveal">
    <a href="{{ route('store.show', $product) }}" class="product-image" aria-label="{{ $product->name }}">
        @if($product->image)
            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" loading="lazy">
        @else
            <img src="{{ asset('images/preview.png') }}" alt="" loading="lazy">
        @endif
        <span class="product-tag">{{ $product->group?->name ?? __('store.group') }}</span>
    </a>
    <div class="p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-sage">{{ $product->company?->name ?? __('store.not_available') }}</p>
        <h3 class="mt-2 text-lg font-bold leading-snug"><a href="{{ route('store.show', $product) }}">{{ $product->name }}</a></h3>
        <p class="mt-2 text-sm text-muted">{{ __('store.ask_price') }}</p>
        <a href="{{ route('store.show', $product) }}" class="product-action">{{ __('store.view_details') }} <span aria-hidden="true">↗</span></a>
    </div>
</article>
