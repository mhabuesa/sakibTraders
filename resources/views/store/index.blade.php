@extends('store.layout')

@section('title', __('store.products'))

@section('content')
    <section class="page-hero"><div class="shell"><span class="eyebrow eyebrow-light">{{ __('store.shop_tag') }}</span><h1>{{ __('store.shop_title') }}</h1><p>{{ __('store.shop_desc') }}</p></div></section>
    <section class="shell section-space">
        <form action="{{ route('store.index') }}" method="GET" class="filter-panel">
            <h2 class="sr-only">{{ __('store.filters') }}</h2>
            <label class="sr-only" for="search">{{ __('store.search') }}</label>
            <input id="search" name="q" value="{{ request('q') }}" placeholder="{{ __('store.search_placeholder') }}" maxlength="100">
            <label class="sr-only" for="group">{{ __('store.group') }}</label>
            <select id="group" name="group"><option value="">{{ __('store.all_groups') }}</option>@foreach($groups as $group)<option value="{{ $group->id }}" @selected(request('group') == $group->id)>{{ $group->name }}</option>@endforeach</select>
            <label class="sr-only" for="company">{{ __('store.company') }}</label>
            <select id="company" name="company"><option value="">{{ __('store.all_companies') }}</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected(request('company') == $company->id)>{{ $company->name }}</option>@endforeach</select>
            <label class="sr-only" for="sort">{{ __('store.sort_name') }}</label>
            <select id="sort" name="sort"><option value="newest" @selected(request('sort') !== 'name')>{{ __('store.sort_new') }}</option><option value="name" @selected(request('sort') === 'name')>{{ __('store.sort_name') }}</option></select>
            <button type="submit" class="button button-green"><span class="button-label">{{ __('store.apply') }}</span></button>
        </form>
        <div class="my-7 flex flex-wrap items-center justify-between gap-3"><p class="font-semibold">{{ __('store.results', ['count' => $products->total()]) }}</p><a class="text-link" href="{{ route('store.index') }}">{{ __('store.clear') }} ×</a></div>
        <p class="info-note mb-8">{{ __('store.filter_note') }}</p>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse($products as $product)
                @include('store.partials.product-card', ['product' => $product])
            @empty
                <p class="text-muted">{{ __('store.no_products') }}</p>
            @endforelse
        </div>
        @if($products->hasPages())
            <nav class="mt-10 flex justify-between gap-4" aria-label="Pagination">
                @if($products->previousPageUrl())<a class="button button-soft" href="{{ $products->previousPageUrl() }}"><span class="button-icon" aria-hidden="true">←</span><span class="button-label">{{ __('store.previous') }}</span></a>@else<span></span>@endif
                @if($products->nextPageUrl())<a class="button button-soft" href="{{ $products->nextPageUrl() }}"><span class="button-label">{{ __('store.next') }}</span><span class="button-icon" aria-hidden="true">→</span></a>@endif
            </nav>
        @endif
    </section>
@endsection
