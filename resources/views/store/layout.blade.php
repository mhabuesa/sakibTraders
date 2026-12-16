<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#153d2a">
    <meta name="description" content="{{ __('store.hero_desc') }}">
    <title>@yield('title', __('store.brand')) | {{ __('store.brand') }}</title>
    @vite(['resources/css/store.css', 'resources/js/store.js'])
</head>
<body class="bg-stone-50 text-forest">
    <div class="utility-bar">
        <div class="shell flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2 text-xs">
            <span class="hidden sm:inline">{{ __('store.season_note') }}</span>
            <div class="flex items-center gap-4">
                <a href="tel:+8801728689080">{{ __('store.call') }}: +880 1728-689080</a>
                <a href="https://wa.me/8801728689080" target="_blank" rel="noopener noreferrer">WhatsApp ↗</a>
            </div>
            <form action="{{ route('store.language.update') }}" method="POST" class="flex items-center gap-1" aria-label="Language">
                @csrf
                <button name="locale" value="bn" class="{{ app()->getLocale() === 'bn' ? 'font-bold text-white' : 'opacity-70' }}" lang="bn">বাংলা</button>
                <span class="opacity-50">/</span>
                <button name="locale" value="en" class="{{ app()->getLocale() === 'en' ? 'font-bold text-white' : 'opacity-70' }}" lang="en">EN</button>
            </form>
        </div>
    </div>
    <header class="site-header">
        <div class="shell flex min-h-20 items-center gap-4">
            <a href="{{ route('home') }}" class="brand shrink-0" aria-label="{{ __('store.brand') }}">
                <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M7 25C8 14 16 7 26 6c0 12-5 19-16 19M8 26c4-7 8-10 14-14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                <span><strong>{{ __('store.brand') }}</strong><small>{{ __('store.brand_sub') }}</small></span>
            </a>
            <nav class="desktop-nav ml-auto hidden items-center gap-6 lg:flex" aria-label="{{ __('store.menu') }}">
                <a href="{{ route('home') }}">{{ __('store.home') }}</a>
                <a href="{{ route('store.index') }}">{{ __('store.products') }}</a>
                <a href="{{ route('home') }}#crops">{{ __('store.crops') }}</a>
                <a href="{{ route('home') }}#advice">{{ __('store.advisory') }}</a>
                <a href="{{ route('store.inquiry') }}">{{ __('store.wholesale') }}</a>
                <a href="{{ route('home') }}#contact">{{ __('store.contact') }}</a>
            </nav>
            <details class="header-search ml-auto lg:ml-0">
                <summary aria-label="{{ __('store.search') }}"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></summary>
                <form action="{{ route('store.index') }}" method="GET" class="header-search-form">
                    <label class="sr-only" for="header-search">{{ __('store.search') }}</label>
                    <input id="header-search" name="q" maxlength="100" placeholder="{{ __('store.search_placeholder') }}">
                    <button class="button button-green" type="submit">{{ __('store.search') }}</button>
                </form>
            </details>
            <a href="{{ route('store.inquiry') }}" class="order-link" aria-label="{{ __('store.order') }}">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 4h2l2 11h10l3-8H6M9 20h.01M17 20h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span class="hidden xl:inline">{{ __('store.order') }}</span><span class="order-count" data-order-count>0</span>
            </a>
            <button type="button" class="menu-button lg:hidden" aria-label="{{ __('store.menu') }}" aria-expanded="false" aria-controls="mobile-menu" data-menu-button>
                <span></span><span></span><span></span>
            </button>
        </div>
        <div id="mobile-menu" class="mobile-menu shell" hidden>
            <nav class="grid gap-1 pb-5" aria-label="{{ __('store.menu') }}">
                <a href="{{ route('home') }}">{{ __('store.home') }}</a><a href="{{ route('store.index') }}">{{ __('store.products') }}</a>
                <a href="{{ route('home') }}#crops">{{ __('store.crops') }}</a><a href="{{ route('home') }}#advice">{{ __('store.advisory') }}</a>
                <a href="{{ route('store.inquiry') }}">{{ __('store.wholesale') }}</a><a href="{{ route('home') }}#contact">{{ __('store.contact') }}</a>
            </nav>
        </div>
    </header>
    <main>@yield('content')</main>
    <footer class="footer">
        <div class="shell grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-3">
            <div><a href="{{ route('home') }}" class="brand footer-brand"><span class="brand-mark" aria-hidden="true">✳</span><span><strong>{{ __('store.brand') }}</strong><small>{{ __('store.brand_sub') }}</small></span></a><p class="mt-5 max-w-xs leading-7 text-white/65">{{ __('store.footer_desc') }}</p></div>
            <div><h2 class="footer-heading">{{ __('store.quick_links') }}</h2><div class="mt-4 grid gap-3 text-white/70"><a href="{{ route('store.index') }}">{{ __('store.products') }}</a><a href="{{ route('home') }}#advice">{{ __('store.advisory') }}</a><a href="{{ route('store.inquiry') }}">{{ __('store.wholesale') }}</a>@auth<a href="{{ route('dashboard') }}">{{ __('store.dashboard') }}</a>@else<a href="{{ route('login') }}">{{ __('store.login') }}</a>@endauth</div></div>
            <div><h2 class="footer-heading">{{ __('store.contact') }}</h2><a class="mt-4 block text-lg font-bold" href="tel:+8801728689080">+880 1728-689080</a><p class="mt-3 text-white/65">{{ __('store.location_desc') }}</p><a class="mt-4 inline-block text-amber-300" href="https://wa.me/8801728689080" target="_blank" rel="noopener noreferrer">WhatsApp ↗</a></div>
        </div>
        <div class="shell border-t border-white/10 py-5 text-xs text-white/55">© {{ date('Y') }} {{ __('store.brand') }}. {{ __('store.copyright') }}</div>
    </footer>
    <a class="floating-whatsapp" href="https://wa.me/8801728689080" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp">
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18a8 8 0 0 1-4.1-1.1l-.4-.2-3 .8.8-2.9-.3-.5A8 8 0 1 1 12 20Zm4.4-5.8c-.2-.1-1.4-.7-1.6-.7-.2-.1-.4-.1-.5.1l-.7.8c-.1.2-.3.2-.5.1a6.6 6.6 0 0 1-3.3-2.9c-.2-.3.2-.3.6-1 .1-.2 0-.3 0-.5l-.7-1.7c-.2-.4-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.4-.2.2-.9.9-.9 2.2s.9 2.5 1 2.7c.1.2 1.8 2.8 4.4 3.8 1.7.7 2.4.7 3.2.6.5-.1 1.4-.6 1.6-1.1.2-.6.2-1 .1-1.1-.1-.2-.3-.2-.5-.3Z"/></svg>
    </a>
    <script>
        window.storeConfig = @js([
            'whatsapp' => '8801728689080',
            'locale' => app()->getLocale(),
            'empty' => __('store.empty_order'),
            'remove' => __('store.remove'),
            'added' => __('store.added'),
            'quantity' => __('store.quantity'),
            'pack' => __('store.pack'),
            'name' => __('store.name'),
            'shop' => __('store.shop_name'),
            'phone' => __('store.phone'),
            'address' => __('store.address'),
            'notes' => __('store.notes'),
            'order' => __('store.order_list'),
            'inquiryError' => __('store.inquiry_error'),
            'storageError' => __('store.storage_error'),
            'calculationResult' => __('store.calculation_result', ['amount' => ':amount']),
            'calculatorError' => __('store.calculator_error'),
        ]);
    </script>
</body>
</html>
