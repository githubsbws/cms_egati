@extends('web.layouts.mainlayout')

@use('App\Helpers\HomeContent')
@php
    $title = __web('contact.title');
    $phone = HomeContent::plain('contact', 'phone');
    $phoneLink = 'tel:'.preg_replace('/[^0-9+]/', '', $phone);
    $mapsUrl = HomeContent::url('contact', 'maps_url');
    $icons = [
        'arrow' => '<path d="M5 19 19 5M5 5h14v14"/>',
        'phone' => '<path d="m7 3 3 5-3 3c2 3 3 4 6 6l3-3 5 3c-1 5-4 5-7 4C8 19 5 16 3 10 2 7 2 4 7 3Z"/>',
        'pin' => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'shield' => '<path d="m12 3 8 3v5c0 5-3 8-8 10-5-2-8-5-8-10V6l8-3Z"/><path d="m8 12 3 3 5-6"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'copy' => '<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V3H3v13h5"/>',
    ];
    $icon = fn (string $name): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>';
    $complaintEmail = HomeContent::plain('contact', 'complaint_email');
@endphp

@section('title', $title.' | '.__web('site.title'))
@section('body_class', 'about-document')

@section('content')
    <div class="ct-page">
        <section class="ct-hero ct-hero-location">
            <div class="ct-crumb"><a href="{{ web_url('') }}">{{ __web('contact.home') }}</a><span>/</span><span>{{ $title }}</span></div>
            <div class="ct-location" id="ct-location">
                <div class="ct-location-heading">
                    <div>
                        <span class="ct-kicker">FIND YOUR WAY TO US</span>
                        <h1>{!! __web('contact.heading') !!}</h1>
                    </div>
                    <a class="ct-outline" href="{{ $mapsUrl }}" target="_blank" rel="noopener">{{ __web('contact.open_maps') }}{!! $icon('arrow') !!}</a>
                </div>
                <div class="ct-location-grid">
                    <div class="ct-map">
                        <iframe title="{{ __web('contact.map_title') }}" src="https://maps.google.com/maps?q=egati&amp;t=m&amp;z=15&amp;output=embed&amp;iwloc=near" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener">{{ __web('contact.map_link') }} ↗</a>
                    </div>
                    <div class="ct-address">
                        <span class="ct-address-icon">{!! $icon('pin') !!}</span>
                        <span class="ct-kicker">OUR OFFICE</span>
                        <h3>{{ HomeContent::text('contact', 'company') }}</h3>
                        <address id="ct-address-text">{!! HomeContent::html('contact', 'address') !!}</address>
                        <div class="ct-address-tools">
                            <button id="ct-copy-address" type="button" data-copied="{{ __web('contact.copied') }}" data-failed="{{ __web('contact.copy_failed') }}">{!! $icon('copy') !!}{{ __web('contact.copy') }}</button>
                            <a href="{{ $phoneLink }}">{!! $icon('phone') !!}{{ $phone }}</a>
                        </div>
                        <p id="ct-copy-status" role="status" aria-live="polite"></p>
                    </div>
                </div>
            </div>
        </section>

        <div class="ct-channels">
            <a href="{{ $phoneLink }}" class="ct-channel">
                <span class="ct-channel-icon">{!! $icon('phone') !!}</span>
                <div><span>{{ __web('contact.call') }}</span><strong>{{ $phone }}</strong><small>{{ __web('contact.company_contact') }}</small></div>
                <b>{!! $icon('arrow') !!}</b>
            </a>
            <button type="button" class="ct-channel" data-ct-scroll="ct-location">
                <span class="ct-channel-icon">{!! $icon('pin') !!}</span>
                <div><span>{{ __web('contact.find_us') }}</span><strong>{{ HomeContent::text('contact', 'find_short') }}</strong><small>{{ HomeContent::text('contact', 'find_sub') }}</small></div>
                <b>{!! $icon('arrow') !!}</b>
            </button>
        </div>

        <section class="ct-complaint" aria-labelledby="ct-complaint-title">
            <div class="ct-complaint-card">
                <span class="ct-complaint-icon">{!! $icon('shield') !!}</span>
                <div class="ct-complaint-copy">
                    <h2 id="ct-complaint-title">{{ HomeContent::text('contact', 'complaint_title') }}</h2>
                    <p>{{ HomeContent::text('contact', 'complaint_text') }}</p>
                </div>
                <a class="ct-complaint-mail" href="mailto:{{ $complaintEmail }}">{!! $icon('mail') !!}<span>{{ $complaintEmail }}</span></a>
            </div>
        </section>
    </div>
@endsection
