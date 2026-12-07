<?php

namespace Tests\Feature\Admin;

use App\Helpers\HomeContent;
use App\Helpers\WebTranslator;
use App\Models\HomeBlock;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Cookie consent bar (admin_menus id 5, Settings): texts and on/off. Its link opens the privacy terms page (see AdminPdpaTest).
 */
class AdminCookieConsentTest extends TestCase
{
    use DatabaseTransactions;

    protected Users $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        HomeBlock::query()->where('code', 'cookie')->delete();
        HomeContent::flush();
        $this->admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $this->admin->_token])->actingAs($this->admin);
    }

    public function test_the_bar_shows_on_every_page_with_the_default_texts(): void
    {
        foreach (['/th', '/en', '/th/business', '/en/contact'] as $path) {
            $this->get($path)->assertOk()->assertSee('data-cookie-consent', false)->assertSee('js/early.js', false)->assertSee('data-cookie-key="egati-cookie-consent-', false);
        }
        $this->get('/th')->assertSee('อนุญาต')->assertSee('ไม่อนุญาต');
        $this->get('/en')->assertSee('Your privacy is important to us.')->assertSee('Allow')->assertSee('Not Allow');
    }

    public function test_the_link_opens_the_privacy_terms_page_with_the_name_of_each_language(): void
    {
        $this->get('/th')->assertSee('href="'.web_url('pdpa-term', 'th').'"', false)->assertSee(WebTranslator::get('cookie.policy_label', 'th'));
        $this->get('/en')->assertSee('href="'.web_url('pdpa-term', 'en').'"', false)->assertSee('Read term and privacy policy');
    }

    public function test_texts_link_and_switch_are_edited_in_the_back_office(): void
    {
        $this->get(route('admin.settings.cookie.edit'))->assertOk()->assertSee('blocks[cookie][plain][enabled]', false)->assertSee('blocks[cookie][texts][th][message]', false)->assertDontSee('policy_file', false)->assertDontSee('policy_url', false);

        $this->put(route('admin.settings.cookie.update'), ['blocks' => ['cookie' => [
            'texts' => ['en' => ['message' => 'We use <b>cookies</b> here.', 'policy_label' => 'Read our policy']],
            'plain' => ['enabled' => '1'],
        ]]])->assertRedirect(route('admin.settings.cookie.edit'));

        $this->get('/en')->assertSee('We use cookies here.')->assertDontSee('<b>cookies</b>', false)->assertSee('Read our policy')->assertSee(web_url('pdpa-term', 'en'), false);

        $this->put(route('admin.settings.cookie.update'), ['blocks' => ['cookie' => ['plain' => ['enabled' => '0']]]]);
        $this->get('/en')->assertDontSee('data-cookie-consent', false);
        $this->get('/th/about')->assertDontSee('data-cookie-consent', false);
    }

    public function test_saving_changes_the_key_so_visitors_are_asked_again(): void
    {
        $this->put(route('admin.settings.cookie.update'), ['blocks' => ['cookie' => ['plain' => ['enabled' => '1']]]]);
        HomeBlock::where('code', 'cookie')->update(['updated_at' => now()->subDay()]);
        HomeContent::flush();
        $first = HomeContent::version('cookie');

        $this->put(route('admin.settings.cookie.update'), ['blocks' => ['cookie' => ['plain' => ['enabled' => '1']]]]);
        HomeContent::flush();

        $this->assertGreaterThan($first, HomeContent::version('cookie'));
        $this->get('/th')->assertSee('egati-cookie-consent-'.HomeContent::version('cookie'), false);
    }

    public function test_invalid_input_is_refused(): void
    {
        $this->put(route('admin.settings.cookie.update'), ['blocks' => ['cookie' => ['plain' => ['enabled' => '2']]]])
            ->assertSessionHasErrors(['blocks.cookie.plain.enabled']);
        $this->assertNull(HomeBlock::find('cookie'));
    }

    public function test_a_user_without_the_menu_is_refused(): void
    {
        $this->actingAs((new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => $this->admin->_token]));

        $this->get(route('admin.settings.cookie.edit'))->assertForbidden();
        $this->put(route('admin.settings.cookie.update'), [])->assertForbidden();
    }
}
