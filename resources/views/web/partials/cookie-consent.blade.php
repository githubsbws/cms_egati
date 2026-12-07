{{-- Cookie consent bar (texts and on/off in Settings > Cookie consent, its link opens the page of Settings > Privacy terms). Included at the top of <body>: the script below hides the bar before the rest of the page is painted for a visitor who already chose. --}}
@use('App\Helpers\HomeContent')
@php
    $cookieEnabled = HomeContent::plain('cookie', 'enabled') === '1';
    $cookieKey = 'egati-cookie-consent-'.HomeContent::version('cookie');
@endphp
@if ($cookieEnabled)
    <script src="{{ asset('js/early.js') }}?v={{ filemtime(public_path('js/early.js')) }}" data-cookie-key="{{ $cookieKey }}"></script>
    <aside class="cookie-consent" data-cookie-consent="{{ $cookieKey }}" role="region" aria-label="{{ __web('cookie.title') }}">
        <p class="cookie-consent__text">
            {{ HomeContent::text('cookie', 'message') }}
            <a href="{{ web_url('pdpa-term') }}">{{ HomeContent::text('cookie', 'policy_label') }}</a>
        </p>
        <div class="cookie-consent__actions">
            <button type="button" class="cookie-consent__button cookie-consent__button--primary" data-cookie-choice="accepted">{{ HomeContent::text('cookie', 'accept') }}</button>
            <button type="button" class="cookie-consent__button" data-cookie-choice="rejected">{{ HomeContent::text('cookie', 'reject') }}</button>
        </div>
    </aside>
@endif
