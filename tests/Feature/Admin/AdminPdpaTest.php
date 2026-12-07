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
            ->assertSee('blocks[pdpa][texts][th][page_title]', false)->assertSee('blocks[pdpa][texts][en][s8_text]', false)->assertSee('M01-05', false);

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
