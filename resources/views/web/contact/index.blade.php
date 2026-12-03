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
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'copy' => '<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V3H3v13h5"/>',
    ];
    $icon = fn (string $name): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>';
    $sent = session('contact_sent') === true;
    $fieldError = fn (string $key): string => (string) $errors->first($key);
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

        <section class="ct-enquiry" id="ct-enquiry">
            <div class="ct-form-panel">
                <div class="ct-form-top">
                    <div>
                        <h3>{{ __web('contact.form_title') }}</h3>
                        <p>{{ __web('contact.required_note') }}</p>
                    </div>
                </div>

                <form id="ct-form" method="POST" action="{{ web_url('contact') }}" novalidate
                      data-err-name="{{ __web('contact.err_name') }}" data-err-email="{{ __web('contact.err_email') }}"
                      data-err-topic="{{ __web('contact.err_topic') }}" data-err-message="{{ __web('contact.err_message') }}">
                    @csrf
                    {{-- Honeypot: hidden from people, bots fill it --}}
                    <div style="position:absolute;left:-9999px;" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                    @if ($errors->any())
                        <div class="ct-form-alert" role="alert">{{ __web('contact.err_failed') }}</div>
                    @endif

                    <div class="ct-field-grid">
                        <div class="ct-field">
                            <label for="ct-name">{{ __web('contact.name') }} <span aria-hidden="true">*</span></label>
                            <input id="ct-name" name="name" type="text" required autocomplete="name" maxlength="120" value="{{ old('name') }}" aria-describedby="ct-name-error" @if ($fieldError('name')) aria-invalid="true" @endif>
                            <span class="ct-error" id="ct-name-error">{{ $fieldError('name') }}</span>
                        </div>
                        <div class="ct-field">
                            <label for="ct-email">{{ __web('contact.email') }} <span aria-hidden="true">*</span></label>
                            <input id="ct-email" name="email" type="email" required autocomplete="email" maxlength="200" value="{{ old('email') }}" aria-describedby="ct-email-error" @if ($fieldError('email')) aria-invalid="true" @endif>
                            <span class="ct-error" id="ct-email-error">{{ $fieldError('email') }}</span>
                        </div>
                        <div class="ct-field">
                            <label for="ct-phone">{{ __web('contact.phone') }}</label>
                            <input id="ct-phone" name="phone" type="tel" autocomplete="tel" maxlength="30" value="{{ old('phone') }}" aria-describedby="ct-phone-error">
                            <span class="ct-error" id="ct-phone-error">{{ $fieldError('phone') }}</span>
                        </div>
                        <div class="ct-field">
                            <label for="ct-organization">{{ __web('contact.organization') }}</label>
                            <input id="ct-organization" name="organization" type="text" autocomplete="organization" maxlength="160" value="{{ old('organization') }}" aria-describedby="ct-organization-error">
                            <span class="ct-error" id="ct-organization-error">{{ $fieldError('organization') }}</span>
                        </div>
                    </div>

                    <div class="ct-field">
                        <label for="ct-topic">{{ __web('contact.topic') }} <span aria-hidden="true">*</span></label>
                        <select id="ct-topic" name="topic" required aria-describedby="ct-topic-error" @if ($fieldError('topic')) aria-invalid="true" @endif>
                            <option value="">{{ __web('contact.topic_select') }}</option>
                            @foreach (\App\Models\ContactMessage::TOPICS as $topic)
                                <option value="{{ $topic }}" @selected(old('topic') === $topic)>{{ __web("contact.topic_{$topic}") }}</option>
                            @endforeach
                        </select>
                        <span class="ct-error" id="ct-topic-error">{{ $fieldError('topic') }}</span>
                    </div>

                    <div class="ct-field">
                        <label for="ct-message">{{ __web('contact.message') }} <span aria-hidden="true">*</span></label>
                        <textarea id="ct-message" name="message" required rows="5" maxlength="2000" aria-describedby="ct-message-error ct-message-count" placeholder="{{ __web('contact.message_placeholder') }}" @if ($fieldError('message')) aria-invalid="true" @endif>{{ old('message') }}</textarea>
                        <div class="ct-message-meta">
                            <span class="ct-error" id="ct-message-error">{{ $fieldError('message') }}</span>
                            <span id="ct-message-count">{{ number_format(mb_strlen((string) old('message'))) }} / 2,000</span>
                        </div>
                    </div>

                    <div class="ct-submit-row">
                        <button class="ct-primary" type="submit">{{ __web('contact.send') }}{!! $icon('arrow') !!}</button>
                        <button type="reset" class="ct-reset">{{ __web('contact.clear') }}</button>
                    </div>

                    <div class="ct-feedback" id="ct-feedback" role="status" aria-live="polite" tabindex="-1" @unless ($sent) hidden @endunless>
                        {!! $icon('check') !!}
                        <div>
                            <strong>{{ __web('contact.sent_title') }}</strong>
                            <p>{{ __web('contact.sent_text') }}</p>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    </div>
@endsection
