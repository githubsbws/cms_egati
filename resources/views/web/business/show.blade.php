@extends('web.layouts.mainlayout')

@php
    $text = $business->translationFor(app()->getLocale(), $defaultLocale);
    $title = (string) $text?->name;
    $facts = collect([['label' => __web('business.country'), 'value' => (string) $text?->country]])->merge($text?->facts ?? []);
@endphp

@section('title', $title.' | '.__web('site.title'))
@section('description', \Illuminate\Support\Str::limit((string) $text?->copy, 160))
@section('og_image', $business->image_url ?? '')
@section('body_class', 'about-document')

@section('content')
    <div class="biz-page biz-detail biz-{{ $business->theme }}">
        <section class="biz-detail-hero">
            <img src="{{ $business->image_url ?? asset('web-assets/hydro.png') }}" alt="{{ $title }}">
            <div class="biz-shade"></div>
            <div class="biz-crumb"><a href="{{ web_url('') }}">{{ __web('business.home') }}</a> / <a href="{{ web_url('business') }}">{{ __web('business.title') }}</a> / <span aria-current="page">{{ $business->short }}</span></div>
            <div class="biz-detail-title">
                <span class="biz-eyebrow">{{ $text?->country }} / {{ $text?->type }}</span>
                <h1>{{ $title }}</h1>
            </div>
            <a class="biz-back" href="{{ web_url('business') }}">← {{ __web('business.all_businesses') }}</a>
        </section>

        <div class="biz-detail-body">
            <section class="biz-overview biz-reveal">
                <div>
                    <span class="biz-eyebrow">BUSINESS OVERVIEW</span>
                    <h2>{{ __web('business.overview') }}</h2>
                    <p>{{ $text?->copy }}</p>
                </div>
                <aside class="biz-stat">
                    <span>{{ $text?->type }}</span>
                    <strong>{{ $business->value }}</strong>
                    <small>{{ $text?->unit }}</small>
                </aside>
            </section>

            <section class="biz-facts biz-reveal">
                @foreach ($facts as $fact)
                    <div><span>{{ sprintf('%02d', $loop->iteration) }}</span><small>{{ $fact['label'] }}</small><strong>{{ $fact['value'] }}</strong></div>
                @endforeach
            </section>

            @if ($business->slug === 'houju')
                @include('web.business.houju')
            @endif

            @if ($business->source_url)
                <div class="biz-source">
                    <p>{{ __web('business.source_note') }}</p>
                    <a href="{{ $business->source_url }}" target="_blank" rel="noopener">{{ __web('business.source_link') }} ↗</a>
                </div>
            @endif

            @if ($others->isNotEmpty())
                <section class="biz-related">
                    <span class="biz-eyebrow">KEEP EXPLORING</span>
                    <h2>{{ __web('business.more') }}</h2>
                    <div class="biz-related-grid">
                        @foreach ($others as $other)
                            @include('web.business.card', ['business' => $other, 'number' => $loop->iteration])
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection
