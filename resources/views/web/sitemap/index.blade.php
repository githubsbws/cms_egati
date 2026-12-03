@extends('web.layouts.mainlayout')

@php
    $title = __web('sitemap.title');
    $icon = fn (string $path): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$path.'</svg>';
@endphp

@section('title', $title.' | '.__web('site.title'))
@section('body_class', 'about-document')

@section('content')
    <div class="sm-page">
        <section class="sm-hero">
            <div class="sm-orbits" aria-hidden="true"><i></i><i></i><i></i><span></span></div>
            <div class="sm-shell sm-hero-inner">
                <div class="sm-crumb"><a href="{{ web_url('') }}">{{ __web('sitemap.home') }}</a><span>/</span><span aria-current="page">{{ $title }}</span></div>
                <div class="sm-hero-grid">
                    <div>
                        <span class="sm-kicker">EGATI WEBSITE DIRECTORY</span>
                        <h1>{{ __web('sitemap.h1') }}</h1>
                        <p>{{ __web('sitemap.lead') }}</p>
                    </div>
                    <div class="sm-hero-mark">{!! $icon('<path d="M4 5h6v5H4zM14 5h6v5h-6zM9 14h6v5H9zM7 10v2h10v-2M12 12v2"/>') !!}<strong>{{ str_pad($total, 2, '0', STR_PAD_LEFT) }}</strong><small>{{ __web('sitemap.destinations') }}</small></div>
                </div>
            </div>
        </section>
        <section class="sm-directory">
            <div class="sm-shell">
                <div class="sm-toolbar sm-reveal">
                    <div><span class="sm-kicker">FIND YOUR WAY</span><h2>{{ __web('sitemap.find') }}</h2></div>
                    <label class="sm-search">{!! $icon('<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>') !!}<span class="sr-only">{{ __web('sitemap.search_label') }}</span><input id="sm-search" type="search" autocomplete="off" placeholder="{{ __web('sitemap.placeholder') }}"><button type="button" data-sm-clear aria-label="{{ __web('sitemap.clear') }}">×</button></label>
                </div>
                <div class="sm-status" role="status"><span data-sm-count>{{ $total }}</span> {{ __web('sitemap.count') }}</div>
                <a class="sm-home-card sm-reveal" href="{{ web_url('') }}" data-sm-home data-sm-text="{{ mb_strtolower(__web('sitemap.home_title').' '.__web('sitemap.home')) }}">
                    <span class="sm-home-icon">{!! $icon('<path d="m3 11 9-8 9 8M5 10v10h14V10M9 20v-6h6v6"/>') !!}</span>
                    <div><small>START HERE</small><h2>{{ __web('sitemap.home_title') }}</h2><p>{{ __web('sitemap.home_text') }}</p></div>
                    <b aria-hidden="true">→</b>
                </a>
                <div class="sm-tree" aria-label="{{ __web('sitemap.categories') }}">
                    @foreach ($groups as $key => $group)
                        <article class="sm-group sm-group--{{ $key }} sm-reveal" data-sm-group>
                            <div class="sm-group-head">
                                <span class="sm-group-icon">{!! $icon($group['icon']) !!}</span>
                                <span class="sm-index">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <div><h2>{{ __web('sitemap.g_'.$key.'_title') }}</h2><p>{{ __web('sitemap.g_'.$key.'_desc') }}</p></div>
                            </div>
                            <div class="sm-links" role="navigation" aria-label="{{ __web('sitemap.g_'.$key.'_title') }}">
                                @foreach ($group['links'] as [$path, $label])
                                    <a class="sm-link" href="{{ web_url($path) }}" data-sm-text="{{ mb_strtolower($label) }}"><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><strong>{{ $label }}</strong><b aria-hidden="true">→</b></a>
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="sm-empty" hidden>
                    <span>{!! $icon('<circle cx="12" cy="12" r="9"/><path d="M9 9h.01M15 9h.01M9 16c2-2 4-2 6 0"/>') !!}</span>
                    <h2>{{ __web('sitemap.empty_title') }}</h2>
                    <p>{{ __web('sitemap.empty_text') }}</p>
                    <button type="button" data-sm-reset>{{ __web('sitemap.show_all') }}</button>
                </div>
            </div>
        </section>
    </div>
@endsection
