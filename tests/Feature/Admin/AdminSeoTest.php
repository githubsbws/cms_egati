<?php

namespace Tests\Feature\Admin;

use App\Helpers\HomeContent;
use App\Models\HomeBlock;
use App\Models\Post;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * SEO (admin_menus id 5, Settings): site-wide defaults, page titles and descriptions, robots.txt and sitemap.xml.
 */
class AdminSeoTest extends TestCase
{
    use DatabaseTransactions;

    protected Users $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        HomeBlock::query()->where('code', 'like', 'seo%')->delete();
        HomeContent::flush();
        $this->admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $this->admin->_token])->actingAs($this->admin);
    }

    public function test_pages_carry_the_default_tags(): void
    {
        $this->get('/en')->assertOk()
            ->assertSee('<title>EGATi | A world of energy. A future together.</title>', false)
            ->assertSee('<meta name="robots" content="index,follow">', false)
            ->assertSee('<meta property="og:title"', false)
            ->assertSee('<meta property="og:locale" content="en_US">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('egati-video-poster.jpg', false)
            ->assertSee('application/ld+json', false)
            ->assertDontSee('google-site-verification', false);
        $this->get('/th/about')->assertOk()->assertDontSee('application/ld+json', false)->assertSee('og:locale" content="th_TH"', false);
    }

    public function test_titles_descriptions_image_and_verification_are_set_in_the_back_office(): void
    {
        $this->get(route('admin.settings.seo.edit'))->assertOk()
            ->assertSee('blocks[seo][texts][th][site_name]', false)
            ->assertSee('blocks[seo][poster]', false)
            ->assertSee('blocks[seo_page_business][texts][en][meta_title]', false)
            ->assertSee('blocks[seo][plain][indexing]', false)
            // an empty box shows in grey what the website uses instead
            ->assertSee('placeholder="Our business | EGATi | A world of energy. A future together."', false)
            ->assertSee('placeholder="EGATi: connecting energy and opportunity', false);

        $this->put(route('admin.settings.seo.update'), ['blocks' => [
            'seo' => [
                'poster' => UploadedFile::fake()->image('share.jpg', 1200, 630),
                'texts' => ['en' => ['site_name' => 'EGATi Test', 'description' => 'Default <b>description</b> of the site']],
                'plain' => ['indexing' => '1', 'google_verification' => 'abcDEF123456_-xyz'],
            ],
            'seo_page_home' => ['texts' => ['en' => ['meta_title' => 'Energy beyond borders', 'meta_description' => 'Home page description']]],
            'seo_page_business' => ['texts' => ['en' => ['meta_title' => 'Our business', 'meta_description' => 'Business page description']]],
        ]])->assertRedirect(route('admin.settings.seo.edit'));

        $image = HomeBlock::findOrFail('seo')->poster_path;
        Storage::disk('public')->assertExists($image);

        $this->get('/en')->assertSee('<title>Energy beyond borders</title>', false)
            ->assertSee('<meta name="description" content="Home page description">', false)
            ->assertSee('property="og:site_name" content="EGATi Test"', false)
            ->assertSee($image, false)
            ->assertSee('<meta name="google-site-verification" content="abcDEF123456_-xyz">', false);
        $this->get('/en/business')->assertSee('<title>Our business | EGATi Test</title>', false)->assertSee('Business page description');
        // a page without its own texts: its own title, with the new site name, and the site description
        $this->get('/en/about')->assertSee(' | EGATi Test</title>', false)->assertSee('Default description of the site')->assertDontSee('<b>description</b>', false);
        // the Thai texts were not set, so Thai pages keep the automatic ones
        $this->get('/th/business')->assertDontSee('Business page description');
    }

    public function test_content_pages_use_their_own_description_and_image(): void
    {
        $this->get('/en/business/namngiep')->assertOk()->assertSee('A hydropower plant in Lao PDR', false)->assertSee('hydro.png', false);

        $post = Post::published()->with('translations')->get()->first(fn (Post $p) => $p->translation('en') !== null);
        if ($post === null) {
            $this->markTestSkipped('No published English news in the database.');
        }
        $this->get('/en/news/'.$post->translation('en')->slug)->assertOk()->assertSee('<meta property="og:type" content="article">', false);
    }

    public function test_switching_indexing_off_blocks_search_engines(): void
    {
        $this->put(route('admin.settings.seo.update'), ['blocks' => ['seo' => ['plain' => ['indexing' => '0']]]])->assertRedirect();

        $this->get('/th')->assertSee('<meta name="robots" content="noindex,nofollow">', false);
        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->assertSee('Disallow: /', false)->assertDontSee('Sitemap:');
    }

    public function test_robots_txt_points_to_the_sitemap(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin', false)->assertSee('Sitemap: '.url('/sitemap.xml'), false);
    }

    public function test_the_sitemap_lists_pages_in_every_language_with_alternates(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();

        $this->assertStringContainsString('<loc>'.url('/th').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/en/about/governance').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/th/business/namngiep').'</loc>', $xml);
        $this->assertStringContainsString('hreflang="en" href="'.url('/en/business/namngiep').'"', $xml);
        $this->assertStringContainsString('<lastmod>', $xml);
        $this->assertStringNotContainsString('/admin', $xml);
        $this->assertNotFalse(simplexml_load_string($xml), 'The sitemap must be valid XML.');
    }

    public function test_invalid_input_is_refused(): void
    {
        $this->put(route('admin.settings.seo.update'), ['blocks' => [
            'seo' => ['texts' => ['th' => ['site_name' => str_repeat('ก', 81)]], 'plain' => ['indexing' => '2', 'google_verification' => '<script>alert(1)</script>']],
            'seo_page_home' => ['texts' => ['th' => ['meta_description' => str_repeat('ก', 301)]]],
        ]])->assertSessionHasErrors(['blocks.seo.texts.th.site_name', 'blocks.seo.plain.indexing', 'blocks.seo.plain.google_verification', 'blocks.seo_page_home.texts.th.meta_description']);
        $this->assertNull(HomeBlock::find('seo'));
    }

    public function test_a_user_without_the_menu_is_refused(): void
    {
        $this->actingAs((new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => $this->admin->_token]));

        $this->get(route('admin.settings.seo.edit'))->assertForbidden();
        $this->put(route('admin.settings.seo.update'), [])->assertForbidden();
    }
}
