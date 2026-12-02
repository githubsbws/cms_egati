{{-- Cookie consent bar (texts, PDF and on/off in Settings > Cookie consent). Included at the top of <body>: the script below hides the bar before the rest of the page is painted for a visitor who already chose. --}}
@use('App\Helpers\HomeContent')
@php
    $cookieEnabled = HomeContent::plain('cookie', 'enabled') === '1';
    $cookieKey = 'egati-cookie-consent-'.HomeContent::version('cookie');
    // The privacy policy: the PDF uploaded for the language, else a link typed in the back office
    $cookiePolicy = HomeContent::fileUrl('cookie', 'policy_file') ?? (trim(HomeContent::plain('cookie', 'policy_url')) !== '' ? HomeContent::url('cookie', 'policy_url') : null);
@endphp
@if ($cookieEnabled)
    <script>
        try {
            if (localStorage.getItem(@json($cookieKey))) {
                document.documentElement.classList.add('cookie-consent-decided');
            }
        } catch (e) {}
    </script>
    <aside class="cookie-consent" data-cookie-consent="{{ $cookieKey }}" role="region" aria-label="{{ __web('cookie.title') }}">
        <p class="cookie-consent__text">
            {{ HomeContent::text('cookie', 'message') }}
            @if ($cookiePolicy)
                <a href="{{ $cookiePolicy }}" target="_blank" rel="noopener">{{ HomeContent::text('cookie', 'policy_label') }}</a>
            @endif
        </p>
        <div class="cookie-consent__actions">
            <button type="button" class="cookie-consent__button cookie-consent__button--primary" data-cookie-choice="accepted">{{ HomeContent::text('cookie', 'accept') }}</button>
            <button type="button" class="cookie-consent__button" data-cookie-choice="rejected">{{ HomeContent::text('cookie', 'reject') }}</button>
        </div>
    </aside>
@endif
