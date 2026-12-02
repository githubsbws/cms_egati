{{-- One business card. Params: $business, $number (1-based), $defaultLocale --}}
@php $text = $business->translationFor(app()->getLocale(), $defaultLocale); @endphp
<a class="biz-card biz-{{ $business->theme }} biz-reveal" href="{{ web_url('business/'.$business->slug) }}" data-biz-type="{{ $business->theme }}">
    <div class="biz-image">
        <img src="{{ $business->image_url ?? asset('web-assets/hydro.png') }}" alt="{{ $text?->name }}" loading="lazy">
        <span>{{ $text?->country }}</span>
        <b>{{ sprintf('%02d', $number) }}</b>
    </div>
    <div class="biz-copy">
        <small>{{ $text?->type }}</small>
        <h3>{{ $text?->name }}</h3>
        <p>{{ __web('business.explore_in') }}{{ $text?->country }}</p>
        <div class="biz-card-bottom">
            <div><strong>{{ $business->value }}</strong><small>{{ $text?->unit }}</small></div>
            <span class="biz-open">{{ __web('business.explore') }} <i aria-hidden="true">↗</i></span>
        </div>
    </div>
</a>
