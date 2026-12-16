<?php

namespace App\Http\Controllers\Web;

use App\Helpers\Seo;
use App\Helpers\Surface;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\CareerJob;
use App\Models\Language;
use App\Models\OrgGroup;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/**
 * robots.txt and sitemap.xml of the website, built from what is published (Settings > SEO controls indexing).
 */
class SeoController extends Controller
{
    /** The links that count the opening of a recruitment document are for visitors, not for crawlers. */
    private const DOCUMENT_LINKS = 'Disallow: /*/careers/documents/';

    /** Fixed pages of the front office (the path after the language). */
    private const PAGES = ['', 'about', 'about/governance', 'about/csr', 'about/structure', 'business', 'news', 'news/videos', 'careers', 'procurement', 'documents', 'documents/credit', 'documents/finance', 'documents/annual', 'contact', 'pdpa-term'];

    /**
     * The back office host (when the hosts are split) is closed to search engines. On the front office the admin
     * paths are listed only while both sides share one host; on its own host they are not there to hide.
     */
    public function robots(Request $request): Response
    {
        $lines = ['User-agent: *'];
        if (Surface::isAdmin($request) || ! Seo::indexing()) {
            $lines[] = 'Disallow: /';
        } elseif (Surface::isSplit()) {
            array_push($lines, 'Allow: /', self::DOCUMENT_LINKS, '', 'Sitemap: '.url('/sitemap.xml'));
        } else {
            array_push($lines, 'Disallow: /admin', 'Disallow: /login', self::DOCUMENT_LINKS, '', 'Sitemap: '.url('/sitemap.xml'));
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * Pages of the front office only: the back office host has no sitemap.
     */
    public function sitemap(Request $request): Response
    {
        abort_if(Surface::isAdmin($request), 404);

        $locales = Language::active()->orderBy('sort_order')->pluck('code');
        $pages = collect(self::PAGES);
        foreach (['board', 'management'] as $section) {
            if (OrgGroup::forSection($section)->where('is_active', true)->exists()) {
                $pages->push("about/{$section}");
            }
        }

        // Every entry: [locale => path after the language], with the last change time
        $entries = $pages->map(fn (string $path): array => ['paths' => $locales->mapWithKeys(fn ($code) => [$code => $path])->all(), 'lastmod' => null]);

        // Only the slugs and the change time are needed, not the article text
        Post::published()->select('id', 'updated_at')->with('translations:id,post_id,locale,slug')->get()->each(function (Post $post) use ($entries, $locales): void {
            $paths = $post->translations->whereIn('locale', $locales)->mapWithKeys(fn ($t) => [$t->locale => 'news/'.$t->slug])->all();
            if ($paths) {
                $entries->push(['paths' => $paths, 'lastmod' => $post->updated_at]);
            }
        });
        Business::active()->get()->each(fn (Business $business) => $entries->push(['paths' => $locales->mapWithKeys(fn ($code) => [$code => 'business/'.$business->slug])->all(), 'lastmod' => $business->updated_at]));
        CareerJob::published()->get()->each(fn (CareerJob $job) => $entries->push(['paths' => $locales->mapWithKeys(fn ($code) => [$code => 'careers/'.$job->slug])->all(), 'lastmod' => $job->updated_at]));

        return response($this->xml($entries), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * @param  Collection<int, array{paths: array<string, string>, lastmod: mixed}>  $entries
     */
    private function xml(Collection $entries): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";

        foreach ($entries as $entry) {
            foreach ($entry['paths'] as $locale => $path) {
                $xml .= '  <url><loc>'.e(web_url($path, $locale)).'</loc>';
                if ($entry['lastmod']) {
                    $xml .= '<lastmod>'.$entry['lastmod']->toAtomString().'</lastmod>';
                }
                foreach ($entry['paths'] as $other => $otherPath) {
                    $xml .= '<xhtml:link rel="alternate" hreflang="'.e($other).'" href="'.e(web_url($otherPath, $other)).'"/>';
                }
                $xml .= "</url>\n";
            }
        }

        return $xml.'</urlset>'."\n";
    }
}
