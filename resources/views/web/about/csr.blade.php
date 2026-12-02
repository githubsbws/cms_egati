@extends('web.layouts.mainlayout')

@use('App\Helpers\HomeContent')
@php
    $title = __web('about.csr_title');
    $paths = [
        'book' => '<path d="M4 5a3 3 0 0 1 3-2h5v17H7a3 3 0 0 0-3 2V5Z"/><path d="M20 5a3 3 0 0 0-3-2h-5v17h5a3 3 0 0 1 3 2V5Z"/>',
        'medical' => '<path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6V3Z"/>',
        'gift' => '<path d="M3 10h18v11H3zM2 6h20v4H2zM12 6v15"/><path d="M12 6H7.5a2.5 2.5 0 1 1 2.1-3.8L12 6Zm0 0h4.5a2.5 2.5 0 1 0-2.1-3.8L12 6Z"/>',
        'wave' => '<path d="M3 8c2-2 4-2 6 0s4 2 6 0 4-2 6 0M3 13c2-2 4-2 6 0s4 2 6 0 4-2 6 0M3 18c2-2 4-2 6 0s4 2 6 0 4-2 6 0"/>',
        'leaf' => '<path d="M20 3C9 2 3 7 5 14c2 6 10 7 13 1 2-4 2-8 2-12Z"/><path d="M4 21 15 10m-7 7v-5m3 2h5"/>',
        'heart' => '<path d="M12 21 3 12C-3 4 7-1 12 6c5-7 15-2 9 6l-9 9Z"/>',
        'zoom' => '<circle cx="10" cy="10" r="7"/><path d="m15 15 6 6M7 10h6m-3-3v6"/>',
    ];
    $icon = fn (string $name): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths[$name].'</svg>';
    // The three photos of the page: image from the back office (or the design's file), size known only for the design's files
    $photos = [1 => ['3024', '4032'], 2 => ['996', '664'], 3 => ['1179', '786']];
    $photo = function (int $n) use ($photos): array {
        $code = "csr_photo{$n}";

        return ['src' => HomeContent::poster($code), 'alt' => HomeContent::text($code, 'alt'), 'size' => HomeContent::hasSavedMedia($code, 'poster') ? null : $photos[$n]];
    };
    $renderPhoto = function (int $n) use ($photo, $icon): string {
        $p = $photo($n);
        $size = $p['size'] ? ' width="'.$p['size'][0].'" height="'.$p['size'][1].'"' : '';

        return '<button type="button" class="rp-photo" data-rp-photo="'.($n - 1).'" aria-label="'.e(__web('about.csr_open_image').$p['alt']).'"><img src="'.e($p['src']).'" alt="'.e($p['alt']).'"'.$size.' loading="lazy"><span class="rp-photo-zoom">'.$icon('zoom').'<span>'.e(__web('about.csr_view_image')).'</span></span></button>';
    };
@endphp

@section('title', $title.' | '.__web('site.title'))
@section('body_class', 'about-document')

@section('content')
    <div class="about-page rp-page rp-csr">
        <section class="rp-heading">
            <div class="rp-wrap">
                <nav class="rp-crumb" aria-label="{{ __web('about.csr_breadcrumb') }}">
                    <a href="{{ web_url('') }}">{{ __web('about.home') }}</a><span>/</span>
                    <a href="{{ web_url('about') }}">{{ __web('about.about_egati_2') }}</a><span>/</span>
                    <a href="{{ web_url('about/governance') }}">{{ __web('about.csr_back_gov') }}</a>
                </nav>
                <div class="rp-heading-row">
                    <div>
                        <span class="rp-kicker">CORPORATE SOCIAL RESPONSIBILITY</span>
                        <h1>{{ $title }}</h1>
                    </div>
                    <div class="rp-emblem">{!! $icon('leaf') !!}</div>
                </div>
            </div>
            <svg class="rp-orbits" viewBox="0 0 600 600" fill="none" aria-hidden="true"><circle cx="300" cy="300" r="185"/><circle cx="300" cy="300" r="245"/><path d="M40 400Q300 0 550 270M70 500Q380 70 590 380"/><circle cx="470" cy="220" r="12" fill="currentColor"/></svg>
        </section>

        <div class="rp-wrap">
            <article class="csr-intro about-reveal">
                <span class="csr-intro-icon">{!! $icon('heart') !!}</span>
                <p>{{ HomeContent::text('csr_intro', 'intro') }}</p>
            </article>

            <section class="csr-social" aria-labelledby="csr-social-title">
                <div class="csr-section-title">
                    <span class="csr-section-number">01</span>
                    <div><span class="rp-kicker">SOCIAL &amp; COMMUNITY</span><h2 id="csr-social-title">{{ __web('about.csr_social_heading') }}</h2></div>
                </div>
                <article class="csr-feature about-reveal">
                    <div class="csr-feature-copy">
                        <span class="csr-topic-icon">{!! $icon('book') !!}</span>
                        <span class="csr-topic-label">{{ __web('about.csr_topic_edu') }}</span>
                        <p>{{ HomeContent::text('csr_social', 'social_1') }}</p>
                    </div>
                    <figure class="csr-scholarship-photo">{!! $renderPhoto(1) !!}<figcaption>{{ HomeContent::text('csr_photo1', 'caption') }}</figcaption></figure>
                </article>
                <div class="csr-community-grid">
                    <article class="csr-community-card csr-community-card--gold about-reveal"><span class="csr-topic-icon">{!! $icon('gift') !!}</span><span class="csr-card-no">02</span><p>{{ HomeContent::text('csr_social', 'social_2') }}</p></article>
                    <article class="csr-community-card csr-community-card--teal about-reveal"><span class="csr-topic-icon">{!! $icon('medical') !!}</span><span class="csr-card-no">03</span><p>{{ HomeContent::text('csr_social', 'social_3') }}</p></article>
                </div>
            </section>
        </div>

        <section class="csr-environment" aria-labelledby="csr-environment-title">
            <div class="rp-wrap csr-environment-grid">
                <div class="csr-environment-copy about-reveal">
                    <div class="csr-section-title csr-section-title--light">
                        <span class="csr-section-number">02</span>
                        <div><span class="rp-kicker">ENVIRONMENT</span><h2 id="csr-environment-title">{{ __web('about.csr_env_heading') }}</h2></div>
                    </div>
                    <span class="csr-topic-icon">{!! $icon('wave') !!}</span>
                    <p>{{ HomeContent::text('csr_environment', 'environment') }}</p>
                </div>
                <div class="csr-environment-photos">
                    <figure class="about-reveal">{!! $renderPhoto(2) !!}</figure>
                    <figure class="about-reveal">{!! $renderPhoto(3) !!}</figure>
                </div>
            </div>
        </section>

        <div class="rp-wrap">
            <article class="csr-closing about-reveal"><span>{!! $icon('leaf') !!}</span><p>{{ HomeContent::text('csr_closing', 'closing') }}</p></article>

            <div class="rp-bottom"><a class="rp-back" href="{{ web_url('about/governance') }}">← {{ __web('about.csr_back_gov') }}</a></div>

            <dialog class="rp-lightbox" aria-label="{{ __web('about.csr_lightbox') }}"
                    data-prev="{{ __web('about.csr_prev') }}" data-next="{{ __web('about.csr_next') }}">
                <form method="dialog"><button class="rp-lightbox-close" aria-label="{{ __web('about.csr_close') }}">×</button></form>
                <img alt="">
                <div class="rp-lightbox-tools">
                    <button type="button" data-rp-step="-1" aria-label="{{ __web('about.csr_prev') }}">←</button>
                    <span aria-live="polite"></span>
                    <button type="button" data-rp-step="1" aria-label="{{ __web('about.csr_next') }}">→</button>
                </div>
            </dialog>
        </div>
    </div>
@endsection
