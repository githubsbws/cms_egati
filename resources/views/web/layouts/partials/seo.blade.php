{{-- Title, description, robots, Open Graph and Twitter tags. Settings > SEO in the back office; see App\Helpers\Seo. --}}
@php
    $seo = \App\Helpers\Seo::meta(
        $__env->yieldContent('title'),
        $__env->yieldContent('description'),
        $__env->yieldContent('og_image'),
        $__env->yieldContent('og_type'),
    );
@endphp
<title>{{ $seo['title'] }}</title>
<meta name="description" content="{{ $seo['description'] }}">
<meta name="robots" content="{{ $seo['robots'] }}">
@if ($seo['verification'] !== '')
    <meta name="google-site-verification" content="{{ $seo['verification'] }}">
@endif
<meta property="og:type" content="{{ $seo['type'] }}">
<meta property="og:site_name" content="{{ $seo['site_name'] }}">
<meta property="og:title" content="{{ $seo['title'] }}">
<meta property="og:description" content="{{ $seo['description'] }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $seo['image'] }}">
<meta property="og:locale" content="{{ $seo['locale'] }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seo['title'] }}">
<meta name="twitter:description" content="{{ $seo['description'] }}">
<meta name="twitter:image" content="{{ $seo['image'] }}">
@if ($seo['jsonld'])
    <script type="application/ld+json">{!! $seo['jsonld'] !!}</script>
@endif
