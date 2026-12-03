<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Language;
use App\Models\OrgGroup;
use Illuminate\Contracts\View\View;

/**
 * The human sitemap page linked from the footer (the XML one for search engines is SeoController::sitemap).
 */
class SitemapController extends Controller
{
    public function index(): View
    {
        $locale = app()->getLocale();
        $defaultLocale = Language::active()->where('is_default', 'y')->value('code');

        $about = ['about', 'about/structure'];
        foreach (['board', 'management'] as $section) {
            if (OrgGroup::forSection($section)->where('is_active', true)->exists()) {
                $about[] = "about/{$section}";
            }
        }
        array_push($about, 'about/governance', 'about/csr');

        $business = [['business', __web('sitemap.l_business')]];
        foreach (Business::active()->ordered()->with('translations')->get() as $item) {
            $business[] = ['business/'.$item->slug, $item->translationFor($locale, $defaultLocale)?->name ?? $item->slug];
        }

        $labelled = fn (array $paths): array => array_map(fn (string $path): array => [$path, __web('sitemap.l_'.str_replace(['/', '-'], '_', $path))], $paths);

        // key => [icon svg path, links as [path, label]]
        $groups = [
            'about' => ['<path d="M4 21h16M6 21V8l6-5 6 5v13M9 12h2m2 0h2m-6 4h2m2 0h2"/>', $labelled($about)],
            'business' => ['<path d="M3 12h18M12 3v18M5.6 5.6l12.8 12.8M18.4 5.6 5.6 18.4"/><circle cx="12" cy="12" r="9"/>', $business],
            'news' => ['<path d="M4 5h12v14H4zM16 8h4v9a2 2 0 0 1-2 2h-2M7 9h6M7 13h6M7 16h3"/>', $labelled(['news', 'news/videos'])],
            'documents' => ['<path d="M6 3h9l4 4v14H6zM14 3v5h5M9 12h6M9 16h6"/>', $labelled(['documents', 'documents/credit', 'documents/finance', 'documents/annual'])],
            'procurement' => ['<path d="M6 7V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2M4 7h16l-1 14H5zM9 11v6m6-6v6"/>', $labelled(['procurement'])],
            'people' => ['<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM19 8v6m3-3h-6"/>', $labelled(['careers'])],
            'contact' => ['<path d="M21 10c0 7-9 12-9 12S3 17 3 10a9 9 0 1 1 18 0Z"/><circle cx="12" cy="10" r="3"/>', $labelled(['contact'])],
        ];
        $groups = array_map(fn (array $group): array => ['icon' => $group[0], 'links' => $group[1]], $groups);

        return view('web.sitemap.index', [
            'groups' => $groups,
            'total' => 1 + array_sum(array_map(fn (array $group): int => count($group['links']), $groups)),
        ]);
    }
}
