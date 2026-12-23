<?php

namespace Tests\Feature\Admin;

use App\Helpers\HomeContent;
use App\Models\HomeAgency;
use App\Models\HomeBlock;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Home page content (admin menu id 2) on the real PostgreSQL connection, rolled back after each test.
 */
class AdminHomeContentTest extends TestCase
{
    use DatabaseTransactions;

    protected Users $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        HomeBlock::query()->delete(); // the shared database may already hold saved content; this is rolled back
        HomeContent::flush();
        $this->admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $this->admin->_token])->actingAs($this->admin);
    }

    public function test_user_without_permission_on_menu_2_is_denied(): void
    {
        $user = (new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => $this->admin->_token]);
        $this->actingAs($user);

        foreach (['admin.content.hero.edit', 'admin.content.story.edit', 'admin.content.presentation.edit', 'admin.content.careers_banner.edit', 'admin.content.agencies.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->put(route('admin.content.hero.update'), [])->assertForbidden();
    }

    public function test_every_page_opens(): void
    {
        foreach (['admin.content.hero.edit', 'admin.content.story.edit', 'admin.content.presentation.edit', 'admin.content.careers_banner.edit', 'admin.content.agencies.index', 'admin.content.agencies.create'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('admin.content.story.edit'))->assertSee('blocks[story_3][texts][th][title]', false);
    }

    public function test_hero_text_is_saved_as_plain_text_and_shown_on_the_home_page(): void
    {
        $this->put(route('admin.content.hero.update'), ['blocks' => ['hero' => [
            'texts' => ['th' => ['heading' => "First line\nSecond <b onclick=\"x()\">line</b><script>alert(1)</script>", 'paragraph' => 'Plain & simple']],
            'plain' => ['primary_url' => 'about/governance'],
        ]]])->assertRedirect(route('admin.content.hero.edit'));

        $heading = HomeBlock::findOrFail('hero')->texts()->where('locale', 'th')->firstOrFail()->fields['heading'];
        $this->assertStringNotContainsString('<', $heading);

        $this->get('/th')->assertOk()->assertSee('First line<br><span>Second linealert(1)</span>', false)->assertSee('Plain &amp; simple', false)->assertSee(web_url('about/governance'));
    }

    public function test_text_saved_earlier_with_markup_is_shown_as_plain_text(): void
    {
        HomeBlock::create(['code' => 'hero'])->texts()->create(['locale' => 'th', 'fields' => ['heading' => 'Old one<br><span>Old two</span>']]);

        $this->get(route('admin.content.hero.edit'))->assertSee("Old one\nOld two", false)->assertDontSee('&lt;span&gt;', false);
        $this->get('/th')->assertSee('Old one<br><span>Old two</span>', false)->assertDontSee('&lt;span&gt;', false);
    }

    public function test_the_form_says_when_a_box_shows_the_default_text(): void
    {
        $labelOf = fn (string $page, string $id): string => preg_match('/for="'.$id.'">(.*?)<\/label>/s', $page, $m) ? $m[1] : '';

        $before = $this->get(route('admin.content.presentation.edit'))->getContent();
        $this->assertStringContainsString('badge', $labelOf($before, 'presentation-th-title'));

        $this->put(route('admin.content.presentation.update'), ['blocks' => ['presentation' => ['texts' => ['th' => ['title' => 'My title']]]]]);
        $after = $this->get(route('admin.content.presentation.edit'))->getContent();

        // The saved th title loses its badge; the th description and the en tab still show the default text
        $this->assertStringNotContainsString('badge', $labelOf($after, 'presentation-th-title'));
        $this->assertStringContainsString('badge', $labelOf($after, 'presentation-th-text'));
        $this->assertStringContainsString('badge', $labelOf($after, 'presentation-en-title'));
    }

    public function test_a_saved_heading_keeps_its_coloured_second_line(): void
    {
        $this->put(route('admin.content.presentation.update'), ['blocks' => ['presentation' => [
            'texts' => ['th' => ['title' => "Line one\r\n\r\nLine <i>two</i> & more\nLine three", 'text' => "Plain\nparagraph"]],
        ]]])->assertSessionHasNoErrors();

        HomeContent::flush();
        $this->assertSame('Line one<br><span>Line two &amp; more<br>Line three</span>', HomeContent::html('presentation', 'title', 'th'));
        $this->get('/th')->assertSee('<h2>Line one<br><span>Line two &amp; more<br>Line three</span></h2>', false);
    }

    public function test_a_one_line_heading_has_no_coloured_part_and_other_fields_get_no_span(): void
    {
        HomeBlock::create(['code' => 'presentation'])->texts()->create(['locale' => 'th', 'fields' => ['title' => 'Only one line']]);
        HomeBlock::create(['code' => 'hero'])->texts()->create(['locale' => 'th', 'fields' => ['paragraph' => "A\nB"]]);
        HomeContent::flush();

        $this->assertSame('Only one line', HomeContent::html('presentation', 'title', 'th'));
        $this->assertStringNotContainsString('<span>', HomeContent::html('hero', 'paragraph', 'th'));
    }

    public function test_every_heading_whose_default_has_a_coloured_part_is_marked_accent(): void
    {
        foreach (['hero', 'story_1', 'story_2', 'story_3', 'presentation'] as $code) {
            $field = $code === 'hero' ? 'heading' : 'title';
            $this->assertTrue(HomeContent::definition($code)['texts'][$field]['accent'] ?? false, "{$code}.{$field} should be accent");
            $this->assertStringContainsString('<span>', HomeContent::defaultText($code, $field, 'th'));
        }
    }

    public function test_an_empty_text_goes_back_to_the_default(): void
    {
        $this->put(route('admin.content.hero.update'), ['blocks' => ['hero' => ['texts' => ['th' => ['heading' => 'Temp']]]]]);
        $this->get('/th')->assertSee('Temp');

        $this->put(route('admin.content.hero.update'), ['blocks' => ['hero' => ['texts' => ['th' => ['heading' => '']]]]]);
        $this->get('/th')->assertDontSee('Temp')->assertSee('video-hero-copy', false);
    }

    public function test_hero_video_and_poster_are_stored_and_replaced(): void
    {
        $this->put(route('admin.content.hero.update'), ['blocks' => ['hero' => [
            'video' => UploadedFile::fake()->create('a.mp4', 500, 'video/mp4'),
            'poster' => UploadedFile::fake()->image('a.jpg'),
        ]]])->assertSessionHasNoErrors();

        $block = HomeBlock::findOrFail('hero');
        $this->publicDisk()->assertExists([$block->video_path, $block->poster_path]);
        $oldVideo = $block->video_path;
        $this->get('/th')->assertSee($this->publicDisk()->url($block->video_path), false);

        $this->put(route('admin.content.hero.update'), ['blocks' => ['hero' => ['video' => UploadedFile::fake()->create('b.webm', 500, 'video/webm')]]]);
        $this->publicDisk()->assertMissing($oldVideo);
        $this->publicDisk()->assertExists(HomeBlock::findOrFail('hero')->video_path);
        $this->publicDisk()->assertExists($block->fresh()->poster_path);
    }

    public function test_a_missing_media_file_falls_back_to_the_default(): void
    {
        HomeBlock::create(['code' => 'hero', 'video_path' => 'home/2026/11/gone.mp4']);

        $this->get('/th')->assertOk()->assertSee('web-assets/clean-energy-flood-mitigation.mp4', false);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->put(route('admin.content.hero.update'), ['blocks' => ['hero' => [
            'video' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
            'poster' => UploadedFile::fake()->create('a.gif', 10, 'image/gif'),
            'plain' => ['primary_url' => 'javascript:alert(1)'],
        ]]])->assertSessionHasErrors(['blocks.hero.video', 'blocks.hero.poster', 'blocks.hero.plain.primary_url']);

        $this->put(route('admin.content.presentation.update'), ['blocks' => ['presentation' => ['plain' => ['duration' => '3 minutes']]]])
            ->assertSessionHasErrors('blocks.presentation.plain.duration');
        $this->assertNull(HomeBlock::find('hero'));
    }

    public function test_story_slides_are_saved_separately_but_no_longer_shown_on_the_home_page(): void
    {
        $this->put(route('admin.content.story.update'), ['blocks' => [
            'story_2' => ['texts' => ['en' => ['title' => 'Second title', 'text' => 'Second text']], 'plain' => ['cta_url' => 'https://example.com/x']],
        ]])->assertSessionHasNoErrors();

        $this->get('/en')->assertOk()->assertDontSee('id="about-story"', false)->assertDontSee('Second title', false);
        $this->assertNull(HomeBlock::where('code', 'story_1')->first()?->texts()->first());
    }

    public function test_the_home_page_no_longer_has_the_quick_access_section(): void
    {
        $this->get('/th')->assertOk()->assertDontSee('id="quick-access"', false)->assertDontSee('href="#quick-access"', false)
            ->assertSee('href="#home-news"', false)->assertSee('id="home-news"', false);
    }

    public function test_the_careers_banner_can_be_switched_off_and_on(): void
    {
        $this->get(route('admin.content.careers_banner.edit'))->assertOk()
            ->assertSee('blocks[careers_banner][plain][show]', false)
            ->assertDontSee('data-bs-toggle="tab"', false);

        // Shown until it is switched off
        $this->get('/th')->assertOk()->assertSee('home-careers-banner', false);

        // The switch is on by default, and sends 0 (hidden field) when it is off
        $switchOn = '/id="careers_banner-plain-show"[^>]*value="1"\s+checked/';
        $this->assertMatchesRegularExpression($switchOn, $this->get(route('admin.content.careers_banner.edit'))->assertSee('role="switch"', false)->assertSee('name="blocks[careers_banner][plain][show]" value="0"', false)->getContent());

        $this->put(route('admin.content.careers_banner.update'), ['blocks' => ['careers_banner' => ['plain' => ['show' => '0']]]])->assertSessionHasNoErrors();
        $this->assertDoesNotMatchRegularExpression($switchOn, $this->get(route('admin.content.careers_banner.edit'))->getContent());
        $this->get('/th')->assertOk()->assertDontSee('home-careers-banner', false)->assertDontSee('home-careers-section', false);
        $this->get('/en')->assertOk()->assertDontSee('home-careers-banner', false);

        $this->put(route('admin.content.careers_banner.update'), ['blocks' => ['careers_banner' => ['plain' => ['show' => '1']]]])->assertSessionHasNoErrors();
        $this->get('/th')->assertOk()->assertSee('home-careers-banner', false);

        $this->put(route('admin.content.careers_banner.update'), ['blocks' => ['careers_banner' => ['plain' => ['show' => '2']]]])
            ->assertSessionHasErrors('blocks.careers_banner.plain.show');
    }

    public function test_presentation_duration_and_text_are_shown(): void
    {
        $this->put(route('admin.content.presentation.update'), ['blocks' => ['presentation' => [
            'texts' => ['th' => ['title' => 'My presentation']],
            'plain' => ['duration' => '1:02:03'],
        ]]])->assertSessionHasNoErrors();

        $this->get('/th')->assertSee('My presentation', false)->assertSee('1:02:03');
    }

    public function test_home_page_shows_every_active_agency(): void
    {
        $response = $this->get('/th')->assertOk();
        $this->assertSame(HomeAgency::where('is_active', true)->count(), substr_count($response->getContent(), 'class="stakeholder-link"'));
    }

    public function test_agency_can_be_added_edited_hidden_ordered_and_deleted(): void
    {
        $count = HomeAgency::count();
        HomeAgency::query()->update(['is_active' => false]);
        $this->post(route('admin.content.agencies.store'), [
            'translations' => ['th' => ['name' => 'Test agency TH'], 'en' => ['name' => 'Test agency EN']],
            'url' => 'https://example.com',
            'logo' => UploadedFile::fake()->image('logo.png'),
            'is_active' => 1,
        ])->assertRedirect(route('admin.content.agencies.index'));

        $agency = HomeAgency::whereHas('translations', fn ($q) => $q->where('name', 'Test agency EN'))->firstOrFail();
        $this->assertSame($count + 1, HomeAgency::count());
        $this->publicDisk()->assertExists($agency->logo_path);
        $this->get('/en')->assertSee('Test agency EN')->assertSee('https://example.com', false);
        $this->get('/th')->assertSee('Test agency TH');

        $logo = $agency->logo_path;
        $this->put(route('admin.content.agencies.update', $agency), [
            'translations' => ['th' => ['name' => 'Renamed TH'], 'en' => ['name' => '']],
            'url' => 'https://example.org',
            'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $agency->refresh()->load('translations');
        $this->assertSame($logo, $agency->logo_path);
        $this->assertNull($agency->translation('en'));
        $this->get('/en')->assertSee('Renamed TH');

        $this->post(route('admin.content.agencies.move', $agency), ['direction' => 'up']);
        $order = HomeAgency::ordered()->pluck('id')->all();
        $this->assertSame($agency->id, $order[count($order) - 2]);
        $this->assertSame(range(1, count($order)), HomeAgency::ordered()->pluck('sort_order')->all());

        $this->patch(route('admin.content.agencies.toggle', $agency));
        $this->get('/th')->assertDontSee('Renamed TH');

        $this->delete(route('admin.content.agencies.destroy', $agency))->assertRedirect(route('admin.content.agencies.index'));
        $this->assertSoftDeleted('home_agencies', ['id' => $agency->id]);
    }

    public function test_agency_validation(): void
    {
        $payload = ['translations' => ['th' => ['name' => 'X']], 'url' => 'https://example.com', 'logo' => UploadedFile::fake()->image('l.png')];

        $this->post(route('admin.content.agencies.store'), array_replace($payload, ['translations' => ['th' => ['name' => '']]]))->assertSessionHasErrors('translations.th.name');
        $this->post(route('admin.content.agencies.store'), array_replace($payload, ['url' => 'javascript:alert(1)']))->assertSessionHasErrors('url');
        $this->post(route('admin.content.agencies.store'), array_diff_key($payload, ['logo' => 1]))->assertSessionHasErrors('logo');
        $this->post(route('admin.content.agencies.store'), array_replace($payload, ['logo' => UploadedFile::fake()->create('l.gif', 5, 'image/gif')]))->assertSessionHasErrors('logo');

        // SVG is refused, with or without script: it is served from the site's own domain
        $bad = UploadedFile::fake()->createWithContent('bad.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->post(route('admin.content.agencies.store'), array_replace($payload, ['logo' => $bad]))->assertSessionHasErrors('logo');
        $plain = UploadedFile::fake()->createWithContent('ok.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><rect width="1" height="1"/></svg>');
        $this->post(route('admin.content.agencies.store'), array_replace($payload, ['logo' => $plain]))->assertSessionHasErrors('logo');

        $this->post(route('admin.content.agencies.store'), $payload)->assertSessionHasNoErrors();
    }
}
