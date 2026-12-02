<?php

namespace Tests\Feature\Admin;

use App\Helpers\HomeContent;
use App\Helpers\WebTranslator;
use App\Models\HomeBlock;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * About the company (admin_menus id 11): the texts of the /about page.
 */
class AdminAboutContentTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        HomeBlock::query()->where('code', 'like', 'about\_%')->delete();
        HomeContent::flush();
        $admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $admin->_token])->actingAs($admin);
    }

    public function test_the_four_pages_open_with_the_default_texts(): void
    {
        foreach (['background' => 'about_bg', 'journey' => 'about_ms3', 'purpose' => 'about_mission', 'values' => 'about_value5'] as $page => $code) {
            $this->get(route("admin.about.{$page}.edit"))->assertOk()->assertSee("blocks[{$code}][texts][th]", false)->assertDontSee('type="file"', false);
        }
        $this->get(route('admin.about.background.edit'))->assertSee('30 ตุลาคม 2550');
    }

    public function test_a_saved_text_shows_on_the_about_page_and_an_empty_one_goes_back_to_the_default(): void
    {
        $this->put(route('admin.about.purpose.update'), ['blocks' => ['about_vision' => ['texts' => ['th' => ['text' => 'วิสัยทัศน์ใหม่ <b>x</b>'], 'en' => ['text' => 'New vision']]]]])
            ->assertRedirect(route('admin.about.purpose.edit'));

        $this->assertSame('New vision', HomeBlock::findOrFail('about_vision')->texts->firstWhere('locale', 'en')->fields['text']);
        $this->get('/en/about')->assertOk()->assertSee('New vision')->assertDontSee('<b>x</b>', false);
        $this->get('/th/about')->assertOk()->assertSee('วิสัยทัศน์ใหม่ x');

        $this->put(route('admin.about.purpose.update'), ['blocks' => ['about_vision' => ['texts' => ['en' => ['text' => '']]]]]);
        HomeContent::flush();
        $this->get('/en/about')->assertDontSee('New vision')->assertSee(e(WebTranslator::get('about.ov_vision_text', 'en')), false);
    }

    public function test_the_about_page_shows_every_section_in_both_languages(): void
    {
        foreach (['th', 'en'] as $locale) {
            $this->get("/{$locale}/about")->assertOk()
                ->assertSee('OUR BACKGROUND')->assertSee('OUR VISION')->assertSee('OUR MISSION')->assertSee('Energetic')->assertSee('Integrity');
        }
    }

    public function test_governance_and_csr_pages_show_the_defaults_in_both_languages(): void
    {
        foreach (['th', 'en'] as $locale) {
            $this->get("/{$locale}/about/governance")->assertOk()->assertSee('GOOD GOVERNANCE POLICY')->assertSee('POLICY IN ACTION');
            $this->get("/{$locale}/about/csr")->assertOk()->assertSee('CORPORATE SOCIAL RESPONSIBILITY')->assertSee('csr-scholarship-2025.jpg', false);
        }
        $this->get('/en/about/governance')->assertSee('Rule of Law');
    }

    public function test_governance_texts_are_saved_and_shown(): void
    {
        $this->get(route('admin.about.governance.edit'))->assertOk()->assertSee('blocks[gov_policies][texts][th][policy_9]', false)->assertDontSee('type="file"', false);

        $this->put(route('admin.about.governance.update'), ['blocks' => [
            'gov_principles' => ['texts' => ['en' => ['principle_1' => 'Legality']]],
            'gov_policies' => ['texts' => ['en' => ['policy_9' => 'Fair recruitment <i>only</i>']]],
        ]])->assertRedirect(route('admin.about.governance.edit'));

        $this->get('/en/about/governance')->assertSee('Legality')->assertSee('Fair recruitment only')->assertDontSee('<i>only</i>', false)->assertSee('Transparency');
    }

    public function test_csr_text_and_photo_can_be_changed(): void
    {
        Storage::fake('public');
        $this->get(route('admin.about.csr.edit'))->assertOk()->assertSee('blocks[csr_photo2][poster]', false)->assertDontSee('blocks[csr_photo2][video]', false);

        $this->put(route('admin.about.csr.update'), ['blocks' => [
            'csr_closing' => ['texts' => ['en' => ['closing' => 'A new closing line']]],
            'csr_photo2' => ['poster' => UploadedFile::fake()->image('crab.jpg'), 'texts' => ['en' => ['alt' => 'New crab photo']]],
        ]])->assertRedirect(route('admin.about.csr.edit'));

        $path = HomeBlock::findOrFail('csr_photo2')->poster_path;
        Storage::disk('public')->assertExists($path);
        $this->get('/en/about/csr')->assertSee('A new closing line')->assertSee('New crab photo')->assertSee($path, false)->assertSee('csr-scholarship-2025.jpg', false);

        $this->put(route('admin.about.csr.update'), ['blocks' => ['csr_photo2' => ['poster' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]]])->assertSessionHasErrors('blocks.csr_photo2.poster');
    }

    public function test_a_user_without_the_menu_is_refused(): void
    {
        $this->actingAs((new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => Users::where('superuser', 1)->firstOrFail()->_token]));

        $this->get(route('admin.about.background.edit'))->assertForbidden();
        $this->put(route('admin.about.values.update'), [])->assertForbidden();
    }
}
