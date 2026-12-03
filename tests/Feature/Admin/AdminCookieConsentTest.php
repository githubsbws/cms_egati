<?php

namespace Tests\Feature\Admin;

use App\Helpers\HomeContent;
use App\Models\HomeBlock;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Cookie consent bar (admin_menus id 5, Settings): texts, privacy policy PDF or link, and on/off.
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
        $this->get('/en')->assertSee('Your privacy is important to us.')->assertSee('Allow')->assertSee('Not Allow')->assertDontSee('Read term and privacy policy');
    }

    public function test_texts_link_and_switch_are_edited_in_the_back_office(): void
    {
        $this->get(route('admin.settings.cookie.edit'))->assertOk()->assertSee('blocks[cookie][plain][enabled]', false)->assertSee('blocks[cookie][texts][th][message]', false)->assertSee('blocks[cookie][files][th][policy_file]', false);

        $this->put(route('admin.settings.cookie.update'), ['blocks' => ['cookie' => [
            'texts' => ['en' => ['message' => 'We use <b>cookies</b> here.', 'policy_label' => 'Read our policy']],
            'plain' => ['enabled' => '1', 'policy_url' => 'https://example.com/cookies'],
        ]]])->assertRedirect(route('admin.settings.cookie.edit'));

        $this->get('/en')->assertSee('We use cookies here.')->assertDontSee('<b>cookies</b>', false)->assertSee('Read our policy')->assertSee('https://example.com/cookies', false);

        $this->put(route('admin.settings.cookie.update'), ['blocks' => ['cookie' => ['plain' => ['enabled' => '0']]]]);
        $this->get('/en')->assertDontSee('data-cookie-consent', false);
        $this->get('/th/about')->assertDontSee('data-cookie-consent', false);
    }

    public function test_the_policy_pdf_is_uploaded_per_language_and_replaces_the_link(): void
    {
        $this->put(route('admin.settings.cookie.update'), ['blocks' => ['cookie' => [
            'plain' => ['enabled' => '1', 'policy_url' => 'https://example.com/cookies'],
            'files' => ['th' => ['policy_file' => UploadedFile::fake()->create('policy-th.pdf', 100, 'application/pdf')]],
        ]]])->assertRedirect(route('admin.settings.cookie.edit'));

        $path = HomeBlock::findOrFail('cookie')->texts->firstWhere('locale', 'th')->fields['policy_file'];
        $this->publicDisk()->assertExists($path);
        $this->get('/th')->assertSee($path, false)->assertDontSee('https://example.com/cookies', false);
        // a language without its own file uses the default language file
        $this->get('/en')->assertSee($path, false);

        $this->get(route('admin.settings.cookie.edit'))->assertSee('blocks[cookie][remove_files][th][policy_file]', false);

        // keeping: a save without a new file leaves it in place
        $this->put(route('admin.settings.cookie.update'), ['blocks' => ['cookie' => ['plain' => ['enabled' => '1']]]]);
        HomeContent::flush();
        $this->publicDisk()->assertExists($path);
        $this->get('/th')->assertSee($path, false);

        // replacing deletes the old file
        $this->put(route('admin.settings.cookie.update'), ['blocks' => ['cookie' => ['files' => ['th' => ['policy_file' => UploadedFile::fake()->create('new.pdf', 50, 'application/pdf')]]]]]);
        $this->publicDisk()->assertMissing($path);
        $new = HomeBlock::findOrFail('cookie')->texts->firstWhere('locale', 'th')->fields['policy_file'];
        $this->publicDisk()->assertExists($new);

        // removing
        $this->put(route('admin.settings.cookie.update'), ['blocks' => ['cookie' => ['remove_files' => ['th' => ['policy_file' => '1']], 'plain' => ['policy_url' => 'https://example.com/cookies']]]]);
        $this->publicDisk()->assertMissing($new);
        HomeContent::flush();
        $this->get('/th')->assertDontSee($new, false)->assertSee('https://example.com/cookies', false);
    }

    public function test_only_pdf_files_are_accepted(): void
    {
        $this->put(route('admin.settings.cookie.update'), ['blocks' => ['cookie' => ['files' => ['th' => ['policy_file' => UploadedFile::fake()->image('x.png')]]]]])
            ->assertSessionHasErrors('blocks.cookie.files.th.policy_file');
        $this->assertNull(HomeBlock::find('cookie'));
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
        $this->put(route('admin.settings.cookie.update'), ['blocks' => ['cookie' => ['plain' => ['enabled' => '2', 'policy_url' => 'javascript:alert(1)']]]])
            ->assertSessionHasErrors(['blocks.cookie.plain.enabled', 'blocks.cookie.plain.policy_url']);
        $this->assertNull(HomeBlock::find('cookie'));
    }

    public function test_a_user_without_the_menu_is_refused(): void
    {
        $this->actingAs((new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => $this->admin->_token]));

        $this->get(route('admin.settings.cookie.edit'))->assertForbidden();
        $this->put(route('admin.settings.cookie.update'), [])->assertForbidden();
    }
}
