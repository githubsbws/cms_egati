{{-- Home page announcement: a full-screen background image and/or an image in the middle of the screen, with one button per language.
     Shown between the times set in Homepage > Event banner. Both images fit the screen of the visitor (see landing-memorial.css).
     The banner is in the first HTML of the page and the head script decides before the first paint, so the home page never flashes first. --}}
@php
    $banner = \App\Models\EventBanner::current();
    $languages = $banner ? \App\Models\Language::active()->orderBy('sort_order')->get() : collect();
    $bannerKey = $banner ? "egati-event-banner-{$banner->id}-{$banner->updated_at?->timestamp}" : null;
@endphp
@if ($banner)
    @push('head')
        <script src="{{ asset('js/early.js') }}?v={{ filemtime(public_path('js/early.js')) }}" data-banner-key="{{ $bannerKey }}"></script>
    @endpush
    @push('banner')
        <section class="memorial-landing" data-event-banner="{{ $bannerKey }}" role="dialog" aria-modal="true" aria-label="{{ __web('banner.label') }}">
            @if ($banner->image_url)
                {{-- The background says nothing by itself when there is an image in the middle, so it has no text alternative then --}}
                <img class="memorial-landing__image" src="{{ $banner->image_url }}" alt="{{ $banner->center_image_url ? '' : __web('banner.alt') }}" fetchpriority="high" decoding="sync">
            @endif
            @if ($banner->center_image_url)
                <div class="memorial-landing__center">
                    <img class="memorial-landing__center-image" src="{{ $banner->center_image_url }}" alt="{{ __web('banner.alt') }}" fetchpriority="high" decoding="sync">
                </div>
            @endif
            <div class="memorial-landing__actions">
                @foreach ($languages as $language)
                    <a class="memorial-landing__button" href="{{ web_locale_url($language->code) }}" data-event-banner-enter>{{ \App\Helpers\WebTranslator::get('banner.enter', $language->code) }} <span aria-hidden="true">→</span></a>
                @endforeach
            </div>
        </section>
    @endpush
@endif
