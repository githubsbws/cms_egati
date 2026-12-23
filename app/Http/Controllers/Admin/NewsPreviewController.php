<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\PermissionHelper;
use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Post;
use Illuminate\Http\Response;

/**
 * Preview of a saved news post, in any status, drawn with the same page the visitors get.
 * Open to the news menu and the approve menu. Never indexed or cached.
 */
class NewsPreviewController extends Controller
{
    public function show(Post $post, ?string $locale = null): Response
    {
        abort_unless(PermissionHelper::canMenu(8) || PermissionHelper::canApproveNews(), 403);

        $post->load(['translations', 'category.translations', 'images']);

        // Languages the post is written in, in the order of the language list
        $codes = Language::active()->orderBy('sort_order')->pluck('code')->filter(fn (string $code): bool => $post->translation($code) !== null)->values();
        abort_if($codes->isEmpty(), 404);

        $default = Language::defaultCode();
        $locale = $locale !== null && $codes->contains($locale) ? $locale : ($codes->contains($default) ? $default : $codes->first());
        app()->setLocale($locale);

        // The language switcher stays in the preview
        view()->share('alternateUrls', Language::active()->pluck('code')->mapWithKeys(
            fn (string $code): array => [$code => route('admin.news.preview', [$post, $codes->contains($code) ? $code : $locale])]
        )->all());

        // The date it will show: the one set, else today (not saved)
        $post->setAttribute('published_at', $post->published_at ?? now());

        $related = Post::published()->translatedIn($locale)->whereKeyNot($post->id)->with(['translations', 'category.translations'])->orderByDesc('published_at')->limit(2)->get();

        $view = view('web.news.show', [
            'post' => $post,
            'translation' => $post->translation($locale),
            'related' => $related,
            'previewStatus' => $post->status,
        ]);

        return response($view)->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'no-store, private');
    }
}
