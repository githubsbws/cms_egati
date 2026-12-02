<?php

namespace App\Helpers;

/**
 * Search engine and social sharing tags of the front office (Settings > SEO in the back office).
 *
 * A fixed page may have its own title and description (blocks seo_page_*); otherwise the page's own title and description
 * are used (news, business and career pages take theirs from their content), then the website-wide defaults (block seo).
 */
class Seo
{
    /**
     * Route name => key of the fixed pages that have SEO texts in the back office.
     *
     * @var array<string, string>
     */
    public const PAGES = [
        'web.home' => 'home',
        'web.about' => 'about',
        'web.about.governance' => 'governance',
        'web.about.csr' => 'csr',
        'web.about.board' => 'board',
        'web.about.management' => 'management',
        'web.about.structure' => 'structure',
        'web.business' => 'business',
        'web.news.index' => 'news',
        'web.news.videos' => 'videos',
        'web.procurement' => 'procurement',
        'web.documents' => 'documents',
        'web.careers' => 'careers',
        'web.contact' => 'contact',
    ];

    public static function pageKey(): ?string
    {
        return self::PAGES[(string) request()->route()?->getName()] ?? null;
    }

    public static function siteName(): string
    {
        return HomeContent::text('seo', 'site_name');
    }

    /**
     * False while the whole website is set to "do not let Google find it" (noindex, and Disallow in robots.txt).
     */
    public static function indexing(): bool
    {
        return HomeContent::plain('seo', 'indexing') !== '0';
    }

    /**
     * @param  string  $title  title of the page as the view set it (HTML-escaped by Blade, may end with " | site title")
     * @return array<string, mixed>
     */
    public static function meta(string $title, string $description, string $image, string $type): array
    {
        $decode = fn (string $text): string => trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5));
        $key = self::pageKey();
        $site = self::siteName();
        $own = fn (string $field): string => $key ? HomeContent::text("seo_page_{$key}", $field) : '';

        $title = $decode($title);
        $webTitle = __web('site.title');
        if ($own('meta_title') !== '') {
            $title = $key === 'home' ? $own('meta_title') : $own('meta_title').' | '.$site;
        } elseif ($title === '') {
            $title = $site;
        } elseif ($site !== $webTitle && str_ends_with($title, ' | '.$webTitle)) {
            $title = substr($title, 0, -strlen($webTitle)).$site;
        }

        $locale = app()->getLocale();

        return [
            'title' => $title,
            'description' => $own('meta_description') ?: $decode($description) ?: HomeContent::text('seo', 'description'),
            'image' => self::absolute($decode($image) ?: HomeContent::poster('seo')),
            'type' => $decode($type) ?: 'website',
            'site_name' => $site,
            'locale' => match ($locale) {
                'th' => 'th_TH',
                'en' => 'en_US',
                default => $locale,
            },
            'robots' => self::indexing() ? 'index,follow' : 'noindex,nofollow',
            'verification' => trim(HomeContent::plain('seo', 'google_verification')),
            'jsonld' => $key === 'home' ? self::organization() : null,
        ];
    }

    public static function absolute(string $url): string
    {
        return preg_match('#^https?://#i', $url) ? $url : url($url);
    }

    /**
     * Organization data for search engines (name, logo, phone), on the home page.
     */
    protected static function organization(): string
    {
        return (string) json_encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => HomeContent::text('contact', 'company'),
            'url' => url('/'),
            'logo' => asset('web-assets/logo.png'),
            'telephone' => HomeContent::plain('contact', 'phone'),
        ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }
}
