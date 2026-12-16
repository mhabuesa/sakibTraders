@extends('store.layout')

@section('title', __('store.inquiry_title'))

@section('content')
    <section class="page-hero"><div class="shell"><span class="eyebrow eyebrow-light">{{ __('store.inquiry_tag') }}</span><h1>{{ __('store.inquiry_title') }}</h1><p>{{ __('store.inquiry_desc') }}</p></div></section>
    <section class="shell section-space">
        <div class="grid items-start gap-8 lg:grid-cols-2">
            <div class="inquiry-card">
                <h2 class="text-2xl font-bold">{{ __('store.order_list') }}</h2>
                <div class="mt-5" data-order-list></div>
                <a class="text-link mt-6 inline-block" href="{{ route('store.index') }}">← {{ __('store.explore') }}</a>
            </div>
            <form class="inquiry-card grid gap-5" data-inquiry-form>
                <label class="field-label">{{ __('store.name') }}<input name="name" maxlength="150" required autocomplete="name"></label>
                <label class="field-label">{{ __('store.shop_name') }}<input name="shop" maxlength="150" autocomplete="organization"></label>
                <label class="field-label">{{ __('store.phone') }}<input name="phone" type="tel" maxlength="40" required autocomplete="tel"></label>
                <label class="field-label">{{ __('store.address') }}<textarea name="address" maxlength="500" rows="2" required autocomplete="street-address"></textarea></label>
                <label class="field-label">{{ __('store.notes') }}<textarea name="notes" maxlength="1000" rows="3" placeholder="{{ __('store.notes_placeholder') }}"></textarea></label>
                <p class="text-sm leading-6 text-muted">{{ __('store.privacy_note') }}</p>
                <p class="text-sm text-red-700" role="alert" data-inquiry-error></p>
                <button class="button button-green" type="submit"><span class="button-label">{{ __('store.send_whatsapp') }}</span><span class="button-icon" aria-hidden="true">↗</span></button>
                <noscript><p class="text-red-700">{{ __('store.privacy_note') }} <a href="https://wa.me/8801728689080">WhatsApp ↗</a></p></noscript>
            </form>
        </div>
    </section>
@endsection
