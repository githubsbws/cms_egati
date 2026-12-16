<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CareerDocumentDownload;
use App\Models\CareerJobDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * The link of every recruitment document on the website. It counts the opening (once per visitor and file within a few
 * minutes, never for bots) and sends the visitor on to the file, which stays where it is (the uploaded PDF or the link on another site).
 */
class CareerDocumentController extends Controller
{
    /** The same visitor opening the same file again within this time is counted once. */
    public const REPEAT_MINUTES = 10;

    /** Part of the user agent of crawlers, link previews, monitors and scripts. */
    private const NOT_A_VISITOR = '/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|uptime|curl|wget|python|java|httpclient|scrapy|headless|lighthouse|axios|go-http/i';

    public function __invoke(Request $request, string $locale, CareerJobDocument $document): RedirectResponse
    {
        // Only the documents of a published position are public
        abort_unless($document->job?->is_published, 404);
        $target = $document->url ?? abort(404);

        if ($this->countsAsAVisit($request, $document)) {
            CareerDocumentDownload::create(['document_id' => $document->id]);
        }

        return redirect()->to($target)->withHeaders([
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    private function countsAsAVisit(Request $request, CareerJobDocument $document): bool
    {
        $agent = (string) $request->userAgent();
        if (! $request->isMethod('GET') || $agent === '' || preg_match(self::NOT_A_VISITOR, $agent)) {
            return false;
        }
        // A browser that loads a link in advance is not a visitor yet
        if (str_contains(strtolower((string) ($request->header('Purpose').$request->header('Sec-Purpose').$request->header('X-Moz'))), 'prefetch')) {
            return false;
        }

        // The visitor is only a salted hash kept for a few minutes in the cache, never stored with the count
        $visitor = hash_hmac('sha256', $request->ip().'|'.$agent, (string) config('app.key'));

        return Cache::add("career-document-opened:{$document->id}:{$visitor}", 1, now()->addMinutes(self::REPEAT_MINUTES));
    }
}
