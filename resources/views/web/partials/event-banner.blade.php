{{-- Home page announcement: a full-screen image with one button per language. Shown between the times set in Settings > Event banner.
     The banner is in the first HTML of the page and the head script decides before the first paint, so the home page never flashes first. --}}
@php
    $banner = \App\Models\EventBanner::current();
    $languages = $banner ? \App\Models\Language::active()->orderBy('sort_order')->get() : collect();
    $bannerKey = $banner ? "egati-event-banner-{$banner->id}-{$banner->updated_at?->timestamp}" : null;
@endphp
@if ($banner)
    @push('head')
        <script>
            try {
                document.documentElement.classList.add(sessionStorage.getItem(@json($bannerKey)) ? 'event-banner-seen' : 'memorial-landing-open');
            } catch (e) {
                document.documentElement.classList.add('memorial-landing-open');
            }
        </script>
    @endpush
    @push('banner')
        <section class="memorial-landing" data-event-banner="{{ $bannerKey }}" role="dialog" aria-modal="true" aria-label="{{ __web('banner.label') }}">
            <img class="memorial-landing__image" src="{{ $banner->image_url }}" alt="{{ __web('banner.alt') }}" fetchpriority="high" decoding="sync">
            <div class="memorial-landing__actions">
                @foreach ($languages as $language)
                    <a class="memorial-landing__button" href="{{ web_locale_url($language->code) }}" data-event-banner-enter>{{ \App\Helpers\WebTranslator::get('banner.enter', $language->code) }} <span aria-hidden="true">→</span></a>
                @endforeach
            </div>
        </section>
    @endpush
@endif
