@extends('web.layouts.mainlayout')

@use('App\Helpers\HomeContent')
@use('App\Helpers\TextBlocks')
@php
    $title = HomeContent::text('pdpa', 'page_title');
    $contactSection = 8;
    $sections = collect(range(1, 8))
        ->map(fn (int $n): array => ['n' => $n, 'id' => "pdpa-{$n}", 'title' => HomeContent::text('pdpa', "s{$n}_title"), 'text' => HomeContent::text('pdpa', "s{$n}_text")])
        ->filter(fn (array $section): bool => $section['title'] !== '' || $section['text'] !== '')
        // A section switched off in the back office (Settings > Privacy terms) is left out, with its entry in the contents list.
        // The numbers shown (01, 02 ...) follow the sections that are left, while 'n' stays the section's own number (its anchor and the contact section)
        ->reject(fn (array $section): bool => HomeContent::plain('pdpa', "show_s{$section['n']}") === '0')
        ->values();
@endphp

@section('title', $title.' | '.__web('site.title'))
@section('body_class', 'about-document')

@section('content')
    <div class="rp-page pd-page">
        <section class="rp-heading">
            <div class="rp-wrap">
                <nav class="rp-crumb" aria-label="{{ __web('about.csr_breadcrumb') }}">
                    <a href="{{ web_url('') }}">{{ __web('pdpa.home') }}</a><span>/</span>
                    <span aria-current="page">{{ $title }}</span>
                </nav>
                <div class="rp-heading-row">
                    <div>
                        <span class="rp-kicker">THAILAND’S PERSONAL DATA PROTECTION ACT (PDPA)</span>
                        <h1>{{ $title }}</h1>
                    </div>
                    <div class="rp-emblem"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 8 3v5c0 5-3 8-8 10-5-2-8-5-8-10V6l8-3Z"/><path d="m8 12 3 3 5-6"/></svg></div>
                </div>
            </div>
            <svg class="rp-orbits" viewBox="0 0 600 600" fill="none" aria-hidden="true"><circle cx="300" cy="300" r="185"/><circle cx="300" cy="300" r="245"/><path d="M40 400Q300 0 550 270M70 500Q380 70 590 380"/><circle cx="470" cy="220" r="12" fill="currentColor"/></svg>
        </section>

        <div class="rp-wrap pd-layout">
            {{-- A div, not <nav> / <header>: the site header styles in style.css apply to those tags everywhere --}}
            <div class="pd-toc" role="navigation" aria-label="{{ __web('pdpa.toc') }}">
                <strong>{{ __web('pdpa.toc') }}</strong>
                <ol>
                    @foreach ($sections as $section)
                        <li><a href="#{{ $section['id'] }}"><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $section['title'] }}</a></li>
                    @endforeach
                </ol>
            </div>

            <div class="pd-content">
                @foreach ($sections as $section)
                    <section class="pd-section" id="{{ $section['id'] }}" aria-labelledby="{{ $section['id'] }}-title">
                        <div class="pd-section-head">
                            <span class="pd-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <h2 id="{{ $section['id'] }}-title">{{ $section['title'] }}</h2>
                        </div>
                        @if ($section['n'] === $contactSection)
                            {{-- Contact: every line as typed, an email or a phone number becomes a link --}}
                            <address class="pd-contact">
                                @foreach (preg_split('/\R/u', $section['text']) ?: [] as $line)
                                    @continue(trim($line) === '')
                                    @php $href = TextBlocks::contactLink($line); @endphp
                                    <span>@if ($href)<a href="{{ $href }}">{{ trim($line) }}</a>@else{{ trim($line) }}@endif</span>
                                @endforeach
                            </address>
                        @else
                            @foreach (TextBlocks::parse($section['text']) as $block)
                                @if ($block['type'] === 'ul')
                                    <ul>
                                        @foreach ($block['items'] as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p>{{ $block['items'][0] }}</p>
                                @endif
                            @endforeach
                        @endif
                    </section>
                @endforeach
            </div>
        </div>
    </div>
@endsection
