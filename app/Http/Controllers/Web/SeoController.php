<?php

namespace App\Http\Controllers\Web;

use App\Helpers\Seo;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\CareerJob;
use App\Models\Language;
use App\Models\OrgGroup;
use App\Models\Post;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/**
 * robots.txt and sitemap.xml of the website, built from what is published (Settings > SEO controls indexing).
 */
class SeoController extends Controller
{
    /** Fixed pages of the front office (the path after the language). */
    private const PAGES = ['', 'about', 'about/governance', 'about/csr', 'about/structure', 'business', 'news', 'news/videos', 'careers', 'procurement', 'documents', 'documents/credit', 'documents/finance', 'documents/annual', 'contact', 'pdpa-term'];

    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        if (Seo::indexing()) {
            array_push($lines, 'Disallow: /admin', 'Disallow: /login', '', 'Sitemap: '.url('/sitemap.xml'));
        } else {
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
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
