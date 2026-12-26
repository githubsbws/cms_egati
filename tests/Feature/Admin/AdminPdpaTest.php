<?php

namespace Tests\Feature\Admin;

use App\Helpers\HomeContent;
use App\Helpers\WebTranslator;
use App\Models\HomeBlock;
use App\Models\Language;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Privacy terms page (PDPA) at /{locale}/pdpa-term, edited in Settings (admin_menus id 5) and linked from the cookie bar.
 */
class AdminPdpaTest extends TestCase
{
    use DatabaseTransactions;

    protected Users $admin;

    protected function setUp(): void
    {
        parent::setUp();
        HomeBlock::query()->where('code', 'pdpa')->delete();
        HomeContent::flush();
        $this->admin = Users::where('superuser', 1)->firstOrFail();
    }

    protected function signIn(): void
    {
        $this->withSession(['session_token' => $this->admin->_token])->actingAs($this->admin);
    }

    public function test_the_page_shows_every_section_in_both_languages(): void
    {
        $th = $this->get('/th/pdpa-term')->assertOk();
        foreach (range(1, 8) as $n) {
            $th->assertSee('id="pdpa-'.$n.'"', false)->assertSee('href="#pdpa-'.$n.'"', false)->assertSee(WebTranslator::get("pdpa.s{$n}_title", 'th'));
        }
        $th->assertSee(WebTranslator::get('pdpa.title', 'th'))->assertSee('<li>Fullname</li>', false)->assertSee('mailto:info@egati.co.th', false)->assertSee('tel:024366909', false);

        $this->get('/en/pdpa-term')->assertOk()->assertSee('Terms and Privacy Policy')->assertSee('Definition of personal data')->assertSee('Rights of the data subject')->assertSee('Personal data controller');
    }

    public function test_the_page_has_no_form_and_is_in_the_sitemap_for_search_engines(): void
    {
        $this->get('/th/pdpa-term')->assertOk()->assertDontSee('<form', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee(web_url('pdpa-term', 'th'), false)->assertSee(web_url('pdpa-term', 'en'), false);
    }

    public function test_texts_are_edited_in_the_back_office_and_saved_as_plain_text(): void
    {
        $this->signIn();
        $this->get(route('admin.settings.pdpa.edit'))->assertOk()
            ->assertSee('blocks[pdpa][texts][th][page_title]', false)->assertSee('blocks[pdpa][texts][en][s8_text]', false)->assertSee('M01-04', false);

        $this->put(route('admin.settings.pdpa.update'), ['blocks' => ['pdpa' => ['texts' => ['en' => [
            'page_title' => 'Our privacy terms',
            's1_title' => 'What we call personal data <script>alert(1)</script>',
            's1_text' => "First paragraph\n- Name\n- Email\n\nLast paragraph",
        ]]]]])->assertRedirect(route('admin.settings.pdpa.edit'));

        $page = $this->get('/en/pdpa-term')->assertOk()->assertSee('Our privacy terms')->assertSee('What we call personal data')->assertDontSee('<script>alert', false);
        $page->assertSee('<p>First paragraph</p>', false)->assertSee('<li>Name</li>', false)->assertSee('<li>Email</li>', false)->assertSee('<p>Last paragraph</p>', false);
        // sections not edited keep the default text; the other language is untouched
        $page->assertSee('Rights of the data subject');
        $this->get('/th/pdpa-term')->assertSee(WebTranslator::get('pdpa.title', 'th'))->assertDontSee('Our privacy terms');
    }

    public function test_each_section_can_be_switched_off_and_on_with_its_own_switch(): void
    {
        $this->signIn();
        $edit = $this->get(route('admin.settings.pdpa.edit'))->assertOk()->assertSee('role="switch"', false)->assertSee('เปิด/ปิดการแสดงผล');
        foreach (range(1, 8) as $n) {
            $edit->assertSee('name="blocks[pdpa][plain][show_s'.$n.']"', false);
        }
        // The switch sits right after its heading in the text tab (the heading box of section 3 comes right after it), not in a side column
        $edit->assertDontSee('id="pdpa-plain-show_s3"', false)->assertSeeInOrder(['for="pdpa-th-s3_title"', 'id="pdpa-th-toggle-show_s3"', 'id="pdpa-th-s3_title"'], false);
        // One copy of the switch in each language tab, kept in step by data-sync-switch
        $this->assertSame(Language::active()->count(), substr_count($edit->getContent(), 'data-sync-switch="pdpa-show_s3"'));
        $this->assertMatchesRegularExpression('/id="pdpa-th-toggle-show_s3"[^>]*value="1"[^>]*data-sync-switch="pdpa-show_s3"\s+checked/', $edit->getContent());

        // Section 3 off: gone from the page and from the contents list, in every language, the others stay
        $this->put(route('admin.settings.pdpa.update'), ['blocks' => ['pdpa' => ['plain' => ['show_s3' => '0']]]])->assertSessionHasNoErrors();
        foreach (['th', 'en'] as $locale) {
            $page = $this->get("/{$locale}/pdpa-term")->assertOk();
            $page->assertDontSee('id="pdpa-3"', false)->assertDontSee('href="#pdpa-3"', false)->assertDontSee(WebTranslator::get('pdpa.s3_title', $locale));
            foreach ([1, 2, 4, 5, 6, 7, 8] as $n) {
                $page->assertSee('id="pdpa-'.$n.'"', false)->assertSee('href="#pdpa-'.$n.'"', false);
            }
        }
        $this->assertDoesNotMatchRegularExpression('/id="pdpa-th-toggle-show_s3"[^>]*data-sync-switch="pdpa-show_s3"\s+checked/', $this->get(route('admin.settings.pdpa.edit'))->getContent());

        // The numbers on the page follow the sections that are left: 01 to 07, not 01, 02, 04 ... 08
        $page = $this->get('/en/pdpa-term')->assertOk()->getContent();
        preg_match_all('/<span class="pd-number">(\d+)<\/span>/', $page, $shown);
        $this->assertSame(['01', '02', '03', '04', '05', '06', '07'], $shown[1]);
        preg_match_all('/<li><a href="#(pdpa-\d)"><span>(\d+)<\/span>/', $page, $contents);
        $this->assertSame(['01', '02', '03', '04', '05', '06', '07'], $contents[2]);
        // The anchors keep the number of the section itself, so a link to a section stays valid
        $this->assertSame(['pdpa-1', 'pdpa-2', 'pdpa-4', 'pdpa-5', 'pdpa-6', 'pdpa-7', 'pdpa-8'], $contents[1]);

        // The text of a hidden section is kept and comes back when it is switched on
        $this->put(route('admin.settings.pdpa.update'), ['blocks' => ['pdpa' => ['texts' => ['en' => ['s3_title' => 'Kept title']], 'plain' => ['show_s3' => '0']]]]);
        $this->get('/en/pdpa-term')->assertDontSee('Kept title');
        // The form always sends every text box again, so the text is sent with the switch
        $this->put(route('admin.settings.pdpa.update'), ['blocks' => ['pdpa' => ['texts' => ['en' => ['s3_title' => 'Kept title']], 'plain' => ['show_s3' => '1']]]])->assertSessionHasNoErrors();
        $this->get('/en/pdpa-term')->assertSee('id="pdpa-3"', false)->assertSee('Kept title');

        // Only 0 and 1 are accepted
        $this->put(route('admin.settings.pdpa.update'), ['blocks' => ['pdpa' => ['plain' => ['show_s2' => '2']]]])->assertSessionHasErrors('blocks.pdpa.plain.show_s2');
    }

    public function test_the_page_still_opens_when_every_section_is_switched_off(): void
    {
        $this->signIn();
        $plain = collect(range(1, 8))->mapWithKeys(fn (int $n): array => ["show_s{$n}" => '0'])->all();
        $this->put(route('admin.settings.pdpa.update'), ['blocks' => ['pdpa' => ['plain' => $plain]]])->assertSessionHasNoErrors();

        $this->get('/th/pdpa-term')->assertOk()->assertDontSee('class="pd-section"', false)->assertSee('data-cookie-consent', false);
    }

    public function test_a_new_language_gets_its_own_tab_and_shows_the_default_language_until_it_is_filled(): void
    {
        Language::create(['code' => 'zz', 'name' => 'Test', 'native_name' => 'Test', 'direction' => 'ltr', 'is_default' => 'n', 'is_active' => 'y', 'sort_order' => 99]);

        $this->signIn();
        $this->get(route('admin.settings.pdpa.edit'))->assertOk()->assertSee('blocks[pdpa][texts][zz][s1_text]', false);

        $this->get('/zz/pdpa-term')->assertOk()->assertSee(WebTranslator::get('pdpa.title', 'th'));

        $this->put(route('admin.settings.pdpa.update'), ['blocks' => ['pdpa' => ['texts' => ['zz' => ['page_title' => 'Zed terms']]]]])->assertRedirect();
        $this->get('/zz/pdpa-term')->assertOk()->assertSee('Zed terms');
    }

    public function test_the_cookie_bar_link_reaches_the_page(): void
    {
        $this->get('/th')->assertSee('href="'.web_url('pdpa-term', 'th').'"', false);
        $this->get('/th/pdpa-term')->assertOk()->assertSee('data-cookie-consent', false);
    }

    public function test_too_long_text_is_refused_and_a_user_without_the_menu_is_blocked(): void
    {
        $this->signIn();
        $this->put(route('admin.settings.pdpa.update'), ['blocks' => ['pdpa' => ['texts' => ['th' => ['s1_text' => str_repeat('ก', 4001)]]]]])->assertSessionHasErrors('blocks.pdpa.texts.th.s1_text');
        $this->assertNull(HomeBlock::find('pdpa'));

        $this->actingAs((new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => $this->admin->_token]));
        $this->get(route('admin.settings.pdpa.edit'))->assertForbidden();
        $this->put(route('admin.settings.pdpa.update'), [])->assertForbidden();
    }
}
