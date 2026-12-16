@extends('store.layout')

@section('title', __('store.home'))

@section('content')
    <section class="hero">
        <div class="hero-photo" role="img" aria-label="{{ __('store.hero_caption') }}"></div>
        <div class="shell hero-content">
            <div class="hero-copy reveal">
                <span class="eyebrow eyebrow-light"><span class="eyebrow-dot"></span>{{ __('store.hero_tag') }}</span>
                <h1>{{ __('store.hero_title') }}</h1>
                <p>{{ __('store.hero_desc') }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('store.index') }}" class="button button-gold"><span class="button-label">{{ __('store.explore') }}</span><span class="button-icon" aria-hidden="true">↗</span></a>
                    <a href="#advice" class="button button-outline-light"><span class="button-label">{{ __('store.get_advice') }}</span><span class="button-icon" aria-hidden="true">→</span></a>
                </div>
            </div>
            <div class="hero-caption hidden md:block"><span class="hero-caption-icon">✳</span><span><strong>{{ __('store.hero_caption') }}</strong><small>{{ __('store.hero_caption_sub') }}</small></span></div>
        </div>
        <div class="hero-index" aria-hidden="true">01 / 04</div>
    </section>

    <div class="benefits"><div class="shell grid gap-4 py-5 sm:grid-cols-3">
        <div><span>✳</span>{{ __('store.promise_1') }}</div><div><span>◎</span>{{ __('store.promise_2') }}</div><div><span>↗</span>{{ __('store.promise_3') }}</div>
    </div></div>

    <section id="crops" class="section-space">
        <div class="shell">
            <div class="section-heading reveal"><div><span class="eyebrow">{{ __('store.crop_eyebrow') }}</span><h2>{{ __('store.crop_title') }}</h2><p>{{ __('store.crop_desc') }}</p></div><a class="text-link" href="https://wa.me/8801728689080" target="_blank" rel="noopener noreferrer">{{ __('store.talk') }} ↗</a></div>
            <div class="crop-grid">
                @foreach(__('store.crop_names') as $crop)
                    <a class="crop-card reveal" href="https://wa.me/8801728689080?text={{ rawurlencode(__('store.crop_message', ['crop' => $crop])) }}" target="_blank" rel="noopener noreferrer">
                        <span class="crop-photo crop-photo-{{ $loop->index + 1 }}"></span>
                        <span class="crop-name">{{ $crop }} <span aria-hidden="true">↗</span></span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section-space bg-cream">
        <div class="shell">
            <div class="section-heading reveal"><div><span class="eyebrow">{{ __('store.category_eyebrow') }}</span><h2>{{ __('store.category_title') }}</h2><p>{{ __('store.category_desc') }}</p></div><a href="{{ route('store.index') }}" class="text-link">{{ __('store.all_products') }} ↗</a></div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($groups as $group)
                    <a class="category-card reveal" href="{{ route('store.index', ['group' => $group->id]) }}">
                        <span class="category-icon" aria-hidden="true">✳</span><span class="category-name">{{ $group->name }}</span><span class="category-arrow" aria-hidden="true">↗</span>
                    </a>
                @empty
                    <p class="text-muted">{{ __('store.no_groups') }}</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="section-space">
        <div class="shell">
            <div class="section-heading reveal"><div><span class="eyebrow">{{ __('store.featured_eyebrow') }}</span><h2>{{ __('store.featured_title') }}</h2><p>{{ __('store.featured_desc') }}</p></div><a href="{{ route('store.index') }}" class="text-link">{{ __('store.all_products') }} ↗</a></div>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @forelse($products as $product)
                    @include('store.partials.product-card', ['product' => $product])
                @empty
                    <p class="text-muted">{{ __('store.no_products') }}</p>
                @endforelse
            </div>
        </div>
    </section>

    <section id="advice" class="section-space bg-cream">
        <div class="shell">
            <div class="section-heading reveal"><div><span class="eyebrow">{{ __('store.advice_eyebrow') }}</span><h2>{{ __('store.advice_title') }}</h2><p>{{ __('store.advice_desc') }}</p></div><a href="https://wa.me/8801728689080" target="_blank" rel="noopener noreferrer" class="text-link">{{ __('store.talk') }} ↗</a></div>
            <div class="grid gap-5 md:grid-cols-3">
                @foreach(__('store.tips') as $tip)
                    <article class="advice-card reveal"><span class="tip-number">{{ $tip['number'] }}</span><h3>{{ $tip['title'] }}</h3><p>{{ $tip['text'] }}</p><a href="https://wa.me/8801728689080?text={{ rawurlencode($tip['title']) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $tip['title'] }} — {{ __('store.talk') }}">↗</a></article>
                @endforeach
            </div>
            <p class="safety-note reveal">{{ __('store.safety') }}</p>
        </div>
    </section>

    <section class="shell section-space">
        <div class="wholesale-banner reveal">
            <div><span class="eyebrow eyebrow-light">{{ __('store.wholesale_tag') }}</span><h2>{{ __('store.wholesale_title') }}</h2><p>{{ __('store.wholesale_desc') }}</p><a href="{{ route('store.inquiry') }}" class="button button-gold"><span class="button-label">{{ __('store.send_inquiry') }}</span><span class="button-icon" aria-hidden="true">↗</span></a></div>
            <span class="wholesale-art" aria-hidden="true">✳</span>
        </div>
    </section>

    <section id="contact" class="pb-20">
        <div class="shell contact-panel reveal">
            <div><span class="eyebrow">{{ __('store.trust_eyebrow') }}</span><h2>{{ __('store.trust_title') }}</h2><p>{{ __('store.trust_desc') }}</p></div>
            <div><span class="contact-icon">☎</span><strong>{{ __('store.helpline') }}</strong><a href="tel:+8801728689080">+880 1728-689080</a></div>
            <div><span class="contact-icon">⌖</span><strong>{{ __('store.location') }}</strong><p>{{ __('store.location_desc') }}</p></div>
        </div>
    </section>
@endsection
