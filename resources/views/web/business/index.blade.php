@extends('web.layouts.mainlayout')

@php
    $title = __web('business.title');
    $count = $businesses->count();
    $showing = fn (int $n): string => __web($n === 1 ? 'business.showing_one' : 'business.showing', null, ['count' => $n]);
@endphp

@section('title', $title.' | '.__web('site.title'))
@section('body_class', 'about-document')

@section('content')
    <div class="biz-page">
        <section class="biz-hero">
            <div class="biz-crumb"><a href="{{ web_url('') }}">{{ __web('business.home') }}</a> / <span>{{ $title }}</span></div>
            <div class="biz-hero-grid">
                <div>
                    <span class="biz-eyebrow">OUR BUSINESS / EGAT INTERNATIONAL</span>
                    <h1>{!! __web('business.hero_title') !!}</h1>
                    <p>{!! __web('business.hero_lead') !!}</p>
                    <button type="button" class="biz-discover" data-biz-discover>{{ __web('business.discover') }} <span>↓</span></button>
                </div>
                <div class="biz-mosaic" data-biz-orbit>
                    <div class="biz-orbit-art" aria-hidden="true"><i></i><i></i><i></i><b></b><b></b><b></b></div>
                    <div class="biz-orbit-core" aria-hidden="true"><span>EGAT</span><strong>i</strong><small>ENERGY BEYOND BORDERS</small></div>
                    @foreach ($businesses->take(3) as $business)
                        @php $text = $business->translationFor(app()->getLocale(), $defaultLocale); @endphp
                        <a href="{{ web_url('business/'.$business->slug) }}" class="biz-orbit-item biz-orbit-item-{{ $loop->index }}" aria-label="{{ $text?->name }}">
                            <span class="biz-orbit-code">{{ $business->code }}</span>
                            <span class="biz-orbit-copy"><strong>{{ $text?->country }}</strong><small>{{ $business->short }}</small></span>
                        </a>
                    @endforeach
                    <p class="biz-orbit-hint">{{ __web('business.orbit_hint') }}</p>
                </div>
            </div>
            <div class="biz-geography">
                @foreach ($businesses as $business)
                    @php $text = $business->translationFor(app()->getLocale(), $defaultLocale); @endphp
                    <a href="{{ web_url('business/'.$business->slug) }}"><span>●</span><div>{{ $text?->country }}<small>{{ $business->short }}</small></div><b aria-hidden="true"></b></a>
                @endforeach
            </div>
        </section>

        <section class="biz-portfolio" id="biz-list">
            <div class="biz-list-head">
                <div>
                    <span class="biz-eyebrow">EXPLORE OUR PORTFOLIO</span>
                    <h2>{{ $title }} <small>{{ sprintf('%02d', $count) }}</small></h2>
                </div>
                <p>{{ __web('business.list_lead') }}</p>
            </div>
            <div class="biz-filter" role="group" aria-label="{{ __web('business.filter_label') }}"
                 data-showing="{{ __web('business.showing') }}" data-showing-one="{{ __web('business.showing_one') }}">
                <button type="button" data-biz-filter="all" aria-pressed="true">{{ __web('business.filter_all') }}</button>
                @foreach ($themes as $theme)
                    <button type="button" data-biz-filter="{{ $theme }}" aria-pressed="false">{{ __web("business.theme_{$theme}") }}</button>
                @endforeach
                <span class="biz-result" role="status">{{ $showing($count) }}</span>
            </div>
            <div class="biz-card-grid">
                @foreach ($businesses as $business)
                    @include('web.business.card', ['business' => $business, 'number' => $loop->iteration])
                @endforeach
            </div>
        </section>

        <section class="biz-end">
            <span class="biz-eyebrow">ENERGY BEYOND BORDERS</span>
            <h2>{!! __web('business.end_title') !!}</h2>
            <a href="{{ web_url('about') }}">{{ __web('business.end_link') }} ↗</a>
            <div class="biz-rings" aria-hidden="true"></div>
        </section>
    </div>
@endsection
