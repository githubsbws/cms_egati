@extends('web.layouts.mainlayout')

@use('App\Helpers\HomeContent')
@php $title = __web('about.about_egati_2'); @endphp

@section('title', $title.' | '.__web('site.title'))
@section('body_class', 'about-document')

@section('content')
    <div class="about-page ac-page ac-overview">
        @include('web.about.header', ['title' => $title, 'overview' => true])

        {{-- Background: texts from the back office (About > Background) --}}
        <section class="ac-company-background" aria-labelledby="ac-background-title">
            <div class="ac-background-copy">
                <span class="ac-kicker">OUR BACKGROUND</span>
                <h2 id="ac-background-title">{{ __web('about.ov_background_heading') }}</h2>
                <p class="ac-background-full">{{ HomeContent::text('about_bg', 'paragraph_1') }}</p>
                <p class="ac-background-full">{{ HomeContent::text('about_bg', 'paragraph_2') }}</p>
            </div>
            <div class="ac-story-photo">
                <img src="{{ web_media('about.overview_photo', 'organization/ca854dd22ed24f.png') }}" alt="EGAT International">
                <div class="ac-established"><span>ESTABLISHED</span><strong>2007</strong><small>{{ __web('about.ov_established_date') }}</small></div>
                <span class="ac-photo-word" aria-hidden="true">INTERNATIONAL ENERGY</span>
            </div>
        </section>

        {{-- Journey: three items --}}
        <section class="ac-history">
            <div class="ac-section-heading">
                <div>
                    <span class="ac-kicker">OUR JOURNEY</span>
                    <h2>{!! __web('about.ov_journey_heading') !!}</h2>
                </div>
                <p>{{ __web('about.ov_journey_lead') }}</p>
            </div>
            <div class="ac-timeline">
                @foreach ([1, 2, 3] as $n)
                    <article class="about-reveal">
                        <div class="ac-date"><strong>{{ HomeContent::text("about_ms{$n}", 'badge') }}</strong><span>{{ HomeContent::text("about_ms{$n}", 'date') }}</span><b aria-hidden="true">0{{ $n }}</b></div>
                        <h3>{{ HomeContent::text("about_ms{$n}", 'title') }}</h3>
                        <p>{{ HomeContent::text("about_ms{$n}", 'text') }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Vision and mission --}}
        <section class="ac-purpose">
            <article class="ac-vision about-reveal">
                <span class="ac-kicker">OUR VISION</span>
                <h2>{{ __web('about.ov_vision_heading') }}</h2>
                <p>{{ HomeContent::text('about_vision', 'text') }}</p>
                <span class="ac-vision-orbit" aria-hidden="true"></span>
            </article>
            <article class="ac-mission about-reveal">
                <span class="ac-kicker">OUR MISSION</span>
                <h2>{{ __web('about.ov_mission_heading') }}</h2>
                <p>{{ HomeContent::text('about_mission', 'text') }}</p>
                <div class="ac-mission-tags">
                    @foreach ([1, 2, 3] as $n)
                        @if (HomeContent::text('about_mission', "tag_{$n}") !== '')
                            <span>{{ HomeContent::text('about_mission', "tag_{$n}") }}</span>
                        @endif
                    @endforeach
                </div>
            </article>
        </section>

        {{-- Five values: the letters spell EGATI --}}
        <section class="ac-values">
            <div class="ac-section-heading">
                <div>
                    <span class="ac-kicker">THE VALUES WE SHARE</span>
                    <h2>{!! __web('about.ov_values_heading') !!}</h2>
                </div>
                <p>{{ __web('about.ov_values_lead') }}</p>
            </div>
            <div class="ac-values-grid">
                @foreach ([1, 2, 3, 4, 5] as $n)
                    @php $name = HomeContent::text("about_value{$n}", 'name'); @endphp
                    <article class="ac-value about-reveal">
                        <div class="ac-value-heading">
                            <span class="ac-value-letter" aria-hidden="true">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
                            <div>
                                <h3>{{ $name }}</h3>
                                <p class="ac-value-tagline">{{ HomeContent::text("about_value{$n}", 'tagline') }}</p>
                            </div>
                        </div>
                        <p>{{ HomeContent::text("about_value{$n}", 'text') }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="ac-explore">
            <div>
                <span class="ac-kicker">GET TO KNOW US</span>
                <h2>{!! __web('about.ov_explore_heading') !!}</h2>
            </div>
            <div>
                @foreach (['structure', 'governance', 'csr'] as $page)
                    <a href="{{ web_url("about/{$page}") }}">{{ __web("about.ov_link_{$page}") }}<span>↗</span></a>
                @endforeach
            </div>
        </section>
    </div>
@endsection
