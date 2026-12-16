<?php

namespace Tests\Feature\Web;

use App\Models\CareerCategory;
use App\Models\CareerDocumentDownload;
use App\Models\CareerJob;
use App\Models\CareerJobDocument;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * The link of a recruitment document counts the opening and sends the visitor to the file
 * (real PostgreSQL connection, every row is rolled back).
 */
class CareerDocumentCountTest extends TestCase
{
    use DatabaseTransactions;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36';

    private const OTHER_BROWSER = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15';

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeJob(array $attributes = []): CareerJob
    {
        $job = CareerJob::create(array_merge([
            'slug' => 'count-'.uniqid(),
            'category_id' => CareerCategory::firstOrFail()->id,
            'vacancies' => 1,
            'start_on' => today()->subDay(),
            'deadline_on' => today()->addWeek(),
            'updated_on' => today(),
            'stage' => 'application',
            'is_published' => true,
        ], $attributes));
        $job->translations()->create(['locale' => 'th', 'title' => 'Count tester', 'department' => 'Dept']);

        return $job;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeDocument(CareerJob $job, array $attributes = []): CareerJobDocument
    {
        return $job->documents()->create(array_merge(['labels' => ['th' => 'Doc'], 'external_url' => 'https://example.com/a.pdf', 'sort_order' => 1], $attributes));
    }

    private function opens(CareerJobDocument $document): int
    {
        return CareerDocumentDownload::where('document_id', $document->id)->count();
    }

    public function test_opening_a_document_is_counted_and_sends_the_visitor_to_the_file(): void
    {
        $job = $this->makeJob();
        $link = $this->makeDocument($job);
        $uploaded = $this->makeDocument($job, ['external_url' => null, 'file_path' => 'careers/2026/12/x.pdf', 'sort_order' => 2]);
        $imported = $this->makeDocument($job, ['file_path' => 'web-assets/careers/old.pdf', 'sort_order' => 3]);

        $response = $this->withHeader('User-Agent', self::BROWSER)->get("/th/careers/documents/{$link->id}");
        $response->assertRedirect('https://example.com/a.pdf')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame(1, $this->opens($link));

        $this->withHeader('User-Agent', self::BROWSER)->get("/en/careers/documents/{$uploaded->id}")->assertRedirect('/storage/careers/2026/12/x.pdf');
        $this->withHeader('User-Agent', self::BROWSER)->get("/th/careers/documents/{$imported->id}")->assertRedirect(asset('web-assets/careers/old.pdf'));
        $this->assertSame(1, $this->opens($uploaded));
        $this->assertSame(1, $this->opens($imported));
    }

    public function test_the_same_visitor_is_counted_once_within_ten_minutes_and_again_later(): void
    {
        $job = $this->makeJob();
        $first = $this->makeDocument($job);
        $second = $this->makeDocument($job, ['sort_order' => 2]);

        $this->withHeader('User-Agent', self::BROWSER)->get("/th/careers/documents/{$first->id}")->assertRedirect();
        $this->withHeader('User-Agent', self::BROWSER)->get("/th/careers/documents/{$first->id}")->assertRedirect();
        $this->assertSame(1, $this->opens($first));

        // Another visitor, and the same visitor on another file, are counted
        $this->withHeader('User-Agent', self::OTHER_BROWSER)->get("/th/careers/documents/{$first->id}")->assertRedirect();
        $this->withHeader('User-Agent', self::BROWSER)->get("/th/careers/documents/{$second->id}")->assertRedirect();
        $this->assertSame(2, $this->opens($first));
        $this->assertSame(1, $this->opens($second));

        $this->travel(11)->minutes();
        $this->withHeader('User-Agent', self::BROWSER)->get("/th/careers/documents/{$first->id}")->assertRedirect();
        $this->assertSame(3, $this->opens($first));
    }

    public function test_bots_scripts_head_requests_and_prefetching_are_not_counted_but_still_get_the_file(): void
    {
        $document = $this->makeDocument($this->makeJob());

        foreach ([
            'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
            'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
            'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
            'curl/8.4.0',
            'python-requests/2.31.0',
            'Mozilla/5.0 (X11; Linux x86_64) HeadlessChrome/120.0 Safari/537.36',
            '',
        ] as $agent) {
            $this->withHeader('User-Agent', $agent)->get("/th/careers/documents/{$document->id}")->assertRedirect('https://example.com/a.pdf');
        }
        $this->withHeader('User-Agent', self::BROWSER)->call('HEAD', "/th/careers/documents/{$document->id}")->assertRedirect('https://example.com/a.pdf');
        $this->withHeaders(['User-Agent' => self::BROWSER, 'Sec-Purpose' => 'prefetch;prerender'])->get("/th/careers/documents/{$document->id}")->assertRedirect();
        $this->assertSame(0, $this->opens($document));

        // None of them used up the visitor's place: the real visit afterwards is counted (the test client keeps the headers it was given, so the prefetch one is removed)
        $this->withoutHeader('Sec-Purpose')->withHeader('User-Agent', self::BROWSER)->get("/th/careers/documents/{$document->id}")->assertRedirect();
        $this->assertSame(1, $this->opens($document));
    }

    public function test_documents_that_are_not_public_give_a_404_and_are_not_counted(): void
    {
        $hidden = $this->makeDocument($this->makeJob(['is_published' => false]));
        $removed = $this->makeJob();
        $ofRemoved = $this->makeDocument($removed);
        $removed->delete();
        $nothingToOpen = $this->makeDocument($this->makeJob(), ['external_url' => null, 'file_path' => null]);

        foreach ([$hidden, $ofRemoved, $nothingToOpen] as $document) {
            $this->withHeader('User-Agent', self::BROWSER)->get("/th/careers/documents/{$document->id}")->assertNotFound();
            $this->assertSame(0, $this->opens($document));
        }
        $this->withHeader('User-Agent', self::BROWSER)->get('/th/careers/documents/999999999')->assertNotFound();
        $this->withHeader('User-Agent', self::BROWSER)->get('/th/careers/documents/abc')->assertNotFound();
        $this->withHeader('User-Agent', self::BROWSER)->get("/xx/careers/documents/{$hidden->id}")->assertNotFound();
    }
}
