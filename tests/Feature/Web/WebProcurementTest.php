<?php

namespace Tests\Feature\Web;

use App\Models\ProcurementMethod;
use App\Models\ProcurementRecord;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Reads the imported procurement data from the real PostgreSQL connection (drafts are created inside a rolled back transaction).
 */
class WebProcurementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_page_renders_in_both_languages_with_tiles_and_detail_dialogs(): void
    {
        $this->get('/th/procurement')->assertOk()->assertSee('proc-category-tile', false)->assertSee('proc-detail-dialog', false);
        $this->get('/en/procurement?category=winner_in')->assertOk()->assertSee('proc-type-winnerOut', false);
        $this->get('/en/procurement?category=winner_in&q=abc&year=2026')->assertOk()
            ->assertSee('/en/procurement?q=abc&amp;year=2026&amp;category=notice#proc-results-top', false);
    }

    public function test_the_language_menu_keeps_the_selected_tab_and_filters(): void
    {
        $page = $this->get('/th/procurement?category=price&year=2026')->assertOk();

        // The menu goes to the same tab in the other language
        $page->assertSee('data-href="'.url('/en/procurement').'?category=price&amp;year=2026"', false);
        // The hreflang links of the page stay clean
        $page->assertSee('hreflang="en" href="'.url('/en/procurement').'"', false);
        $this->get('/th/procurement')->assertSee('data-href="'.url('/en/procurement').'"', false);
    }

    public function test_every_category_and_sort_renders(): void
    {
        foreach (['all', ...ProcurementRecord::TYPES] as $category) {
            foreach (['new', 'old', 'title', 'high', 'low'] as $sort) {
                $this->get("/th/procurement?category={$category}&sort={$sort}&files=1")->assertOk();
            }
        }
    }

    public function test_filters_narrow_the_results(): void
    {
        $record = ProcurementRecord::published()->where('type', 'winner_in')->whereNotNull('method_id')->whereNotNull('vendor_id')->firstOrFail();
        $response = $this->get('/th/procurement?'.http_build_query(['category' => 'winner_in', 'year' => $record->fiscal_year, 'method' => $record->method_id, 'q' => $record->vendor->name]))->assertOk();
        $this->assertGreaterThan(0, substr_count($response->getContent(), 'class="proc-announcement"'));
        $this->get('/th/procurement?q=zzzz-no-such-record-zzzz')->assertOk()->assertSee('proc-empty', false);
    }

    public function test_pagination_and_invalid_query_values(): void
    {
        $this->get('/th/procurement?category=winner_in&size=10&page=2')->assertOk()->assertSee('aria-current="page"', false);
        $this->get('/th/procurement?category=bogus&sort=x&year=abc&size=999&method[]=1')->assertOk();
    }

    public function test_four_category_tiles_and_the_winner_tile_covers_both_award_types(): void
    {
        $response = $this->get('/th/procurement')->assertOk();
        $this->assertSame(4, substr_count($response->getContent(), 'class="proc-category-tile'));

        $both = ProcurementRecord::published()->whereIn('type', ['winner_in', 'winner_out'])->count();
        $this->get('/th/procurement?category=winner_out&size=50')->assertOk()->assertSee(number_format($both));
    }

    public function test_visitors_cannot_tell_who_announced_an_award(): void
    {
        foreach (['winner_in' => 'Award by division 8842', 'winner_out' => 'Award by unit 8842'] as $type => $title) {
            ProcurementRecord::create(['type' => $type, 'fiscal_year' => 2026, 'title' => $title, 'status' => 'published']);
        }

        foreach (['th', 'en'] as $locale) {
            $html = $this->get("/{$locale}/procurement?category=winner_out&q=8842")->assertOk()->getContent();

            $this->assertSame(2, substr_count($html, 'class="proc-announcement"'));
            // two cards and their two detail dialogs, all in the winnerOut look
            $this->assertSame(4, substr_count($html, 'data-proc-category="winnerOut"'));
            $this->assertStringNotContainsString('winnerIn', $html);
            $this->assertStringNotContainsString('winner_in', $html);
            $this->assertStringNotContainsString('โดย สพจ', $html);
            $this->assertStringNotContainsString('requesting units', $html);
        }
    }

    public function test_the_detail_dialog_groups_documents_by_type_with_the_newest_file_first(): void
    {
        $record = ProcurementRecord::create(['type' => 'plan', 'fiscal_year' => 2026, 'title' => 'Grouped plan 5521', 'status' => 'published']);
        $record->attachments()->create(['kind' => 'plan', 'external_url' => 'https://example.com/old.pdf', 'original_name' => 'older-file.pdf']);
        $record->attachments()->create(['kind' => 'plan', 'external_url' => 'https://example.com/new.pdf', 'original_name' => 'newer-file.pdf']);
        $record->attachments()->create(['kind' => 'cancellation', 'external_url' => 'https://example.com/c.pdf', 'original_name' => 'cancel.pdf']);

        $html = $this->get('/en/procurement?q=5521')->assertOk()->assertSee('Procurement Plan Announcement')->assertSee('Procurement Plan Cancellation')->getContent();
        $this->assertLessThan(strpos($html, 'older-file.pdf'), strpos($html, 'newer-file.pdf'));
        $this->assertSame(3, substr_count($html, 'class="proc-document-group '));
        $this->assertStringContainsString('proc-change-tag', $html);
    }

    public function test_drafts_are_hidden(): void
    {
        $method = ProcurementMethod::firstOrFail();
        ProcurementRecord::create(['type' => 'plan', 'fiscal_year' => 2026, 'title' => 'Hidden draft plan 7731', 'method_id' => $method->id, 'status' => 'draft']);
        ProcurementRecord::create(['type' => 'plan', 'fiscal_year' => 2026, 'title' => 'Visible plan 7731', 'status' => 'published']);

        $this->get('/th/procurement?q=7731')->assertOk()->assertSee('Visible plan 7731')->assertDontSee('Hidden draft plan 7731');
    }

    /**
     * The choices of the method filter as [id, label], read from the page.
     *
     * @return list<array{id: int, label: string}>
     */
    private function methodOptions(string $html): array
    {
        preg_match('#<select name="method".*?</select>#s', $html, $select);
        preg_match_all('#<option value="(\d+)"[^>]*>\s*(.*?)\s*</option>#s', $select[0] ?? '', $options, PREG_SET_ORDER);

        return array_map(fn (array $option): array => ['id' => (int) $option[1], 'label' => html_entity_decode($option[2])], $options);
    }

    /**
     * The competitive method with one published price record (the migration adds the method, so the test makes sure it exists).
     */
    private function competitiveMethod(): ProcurementMethod
    {
        $method = ProcurementMethod::firstOrCreate(['name' => ProcurementMethod::PRICE_METHODS[1]], ['name_en' => 'Competitive method', 'sort_order' => 99, 'is_active' => 'y']);
        ProcurementRecord::firstOrCreate(['title' => 'Competitive price 4471'], ['type' => 'price', 'fiscal_year' => 2026, 'method_id' => $method->id, 'status' => 'published', 'published_on' => '2026-01-15']);

        return $method;
    }

    public function test_the_price_page_offers_only_the_specific_and_the_competitive_method(): void
    {
        $specific = ProcurementMethod::where('name', ProcurementMethod::PRICE_METHODS[0])->firstOrFail();
        $competitive = $this->competitiveMethod();

        $options = $this->methodOptions($this->get('/th/procurement?category=price')->assertOk()->getContent());
        $this->assertSame([$specific->id, $competitive->id], array_column($options, 'id'));
        $this->assertSame([$specific->labelFor('th'), $competitive->labelFor('th')], array_column($options, 'label'));

        $options = $this->methodOptions($this->get('/en/procurement?category=price')->getContent());
        $this->assertSame([$specific->labelFor('en'), 'Competitive method'], array_column($options, 'label'));
    }

    public function test_other_pages_do_not_list_a_method_that_only_price_records_use(): void
    {
        $competitive = $this->competitiveMethod();
        if (ProcurementRecord::published()->where('type', '!=', 'price')->where('method_id', $competitive->id)->exists()) {
            $this->markTestSkipped('The competitive method is already used outside the price records.');
        }
        $expected = ProcurementMethod::whereHas('records', fn ($q) => $q->published()->where('type', '!=', 'price'))->orderBy('name')->pluck('id')->all();

        foreach (['plan', 'notice', 'winner_out'] as $category) {
            $options = $this->methodOptions($this->get("/th/procurement?category={$category}")->assertOk()->getContent());
            $this->assertSame($expected, array_column($options, 'id'), $category);
        }
        // the page of all categories lists it, since price records are in it
        $this->assertContains($competitive->id, array_column($this->methodOptions($this->get('/th/procurement?category=all')->getContent()), 'id'));
    }

    public function test_price_records_are_filtered_and_labelled_by_the_competitive_method(): void
    {
        $competitive = $this->competitiveMethod();

        $page = $this->get('/th/procurement?category=price&method='.$competitive->id)->assertOk();
        $page->assertSee('Competitive price 4471')->assertSee('<span class="proc-method-tag">'.$competitive->name.'</span>', false)->assertSee('<dd>'.$competitive->name.'</dd>', false);
        $this->assertSame(
            ProcurementRecord::published()->where('type', 'price')->where('method_id', $competitive->id)->count(),
            substr_count($page->getContent(), 'class="proc-announcement"'),
        );
    }

    public function test_a_method_the_price_page_does_not_offer_is_ignored_and_changing_category_drops_the_method(): void
    {
        $this->competitiveMethod();
        $other = ProcurementMethod::whereNotIn('name', ProcurementMethod::PRICE_METHODS)->whereHas('records', fn ($q) => $q->published())->firstOrFail();
        $count = fn (string $url): int => substr_count($this->get($url)->assertOk()->getContent(), 'class="proc-announcement"');

        $this->assertSame($count('/th/procurement?category=price&size=50'), $count('/th/procurement?category=price&size=50&method='.$other->id));

        $this->get('/th/procurement?category=price&method='.$other->id)->assertSee('/th/procurement?category=notice#proc-results-top', false);
    }
}
