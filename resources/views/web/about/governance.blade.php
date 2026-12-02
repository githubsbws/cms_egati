@extends('web.layouts.mainlayout')

@use('App\Helpers\HomeContent')
@php
    $title = __web('about.gov_title');
    $paths = [
        'shield' => '<path d="m12 3 8 3v5c0 5-3 8-8 10-5-2-8-5-8-10V6l8-3Z"/><path d="m8 12 3 3 5-6"/>',
        'law' => '<path d="M12 3v18M5 21h14M4 7h16M6 7l-4 8h8L6 7Zm12 0-4 8h8l-4-8Z"/>',
        'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'people' => '<circle cx="9" cy="8" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3M17 5a3 3 0 0 1 0 6m2 10v-3a5 5 0 0 0-2-4"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="m7 12 3 3 7-7"/>',
        'value' => '<path d="M4 18h16M6 15l4-4 3 2 5-6M18 7h-4m4 0v4"/>',
        'risk' => '<path d="M12 3 3 20h18L12 3Z"/><path d="M12 9v4m0 3h.01"/>',
        'work' => '<path d="M4 7h16v13H4zM9 7V4h6v3M4 12h16"/>',
        'world' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
        'committee' => '<path d="M5 4h14v16H5zM8 9h8M8 13h8M8 17h5"/>',
        'info' => '<path d="M5 3h10l4 4v14H5zM14 3v6h5M8 13h8M8 17h6"/>',
        'alert' => '<path d="M12 3v12m0 4v.01M5 7a9 9 0 1 0 14 0"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
    ];
    $icon = fn (string $name): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths[$name].'</svg>';
    $principleIcons = ['law', 'heart', 'eye', 'people', 'check', 'value'];
    $policyIcons = ['shield', 'risk', 'work', 'world', 'committee', 'info', 'alert', 'star', 'search'];
@endphp

@section('title', $title.' | '.__web('site.title'))
@section('body_class', 'about-document')

@section('content')
    <div class="about-page gv-page">
        <section class="gv-heading">
            <div class="gv-crumb"><a href="{{ web_url('') }}">{{ __web('about.home') }}</a><span>/</span><a href="{{ web_url('about') }}">{{ __web('about.about_egati_2') }}</a><span>/</span><span aria-current="page">{{ $title }}</span></div>
            <div class="gv-heading-row">
                <div>
                    <span class="gv-kicker">GOOD GOVERNANCE POLICY</span>
                    <h1>{{ $title }}</h1>
                    <p>{{ __web('about.gov_subtitle') }}</p>
                </div>
                <span class="gv-heading-icon">{!! $icon('shield') !!}</span>
            </div>
            <div class="gv-heading-art" aria-hidden="true"><i></i><i></i><i></i></div>
        </section>

        <main class="gv-content">
            <section class="gv-intro" aria-labelledby="gv-intro-title">
                <div class="gv-intro-mark">{!! $icon('shield') !!}</div>
                <div>
                    <span class="gv-section-label">{{ __web('about.gov_commitment') }}</span>
                    <h2 id="gv-intro-title">{{ __web('about.gov_intro_heading') }}</h2>
                    <p>{{ HomeContent::text('gov_intro', 'intro') }}</p>
                </div>
            </section>

            <section class="gv-transition" aria-label="{{ __web('about.gov_update_label') }}">
                <article><span>01</span><div><small>{{ __web('about.gov_update_kicker') }}</small><p>{{ HomeContent::text('gov_intro', 'repeal') }}</p></div></article>
                <article><span>02</span><div><small>{{ __web('about.gov_framework') }}</small><p>{{ HomeContent::text('gov_intro', 'policy_lead') }}</p></div></article>
            </section>

            <section class="gv-policy" aria-labelledby="gv-policy-title">
                <div class="gv-policy-heading">
                    <span class="gv-section-label">POLICY IN ACTION</span>
                    <h2 id="gv-policy-title">{{ __web('about.gov_policy_heading') }}</h2>
                    <p>{{ __web('about.gov_policy_sub') }}</p>
                </div>
                <div class="gv-policy-list">
                    @foreach (range(1, 9) as $n)
                        <article class="gv-policy-item {{ $n === 1 ? 'gv-policy-item--principles' : '' }} about-reveal">
                            <span class="gv-policy-number">{{ sprintf('%02d', $n) }}</span>
                            <span class="gv-policy-icon">{!! $icon($policyIcons[$n - 1]) !!}</span>
                            <div class="gv-policy-copy">
                                @if ($n === 1)
                                    <h3>{{ __web('about.gov_principles_applied') }}</h3>
                                @endif
                                <p>{{ HomeContent::text('gov_policies', "policy_{$n}") }}</p>
                                @if ($n === 1)
                                    <div class="gv-principle-inline">
                                        @foreach (range(1, 6) as $p)
                                            <span class="gv-principle-chip"><i>{!! $icon($principleIcons[$p - 1]) !!}</i><b>0{{ $p }}</b><em>{{ HomeContent::text('gov_principles', "principle_{$p}") }}</em></span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        </main>
    </div>
@endsection
