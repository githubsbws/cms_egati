<?php

namespace Tests\Feature;

use App\Helpers\HomeContent;
use App\Helpers\Seo;
use App\Models\HomeBlock;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Front office and back office on their own hosts (WEB_HOST / ADMIN_HOST): each host only serves its own side,
 * the other side answers 404, and with the split off everything works from every host as before.
 */
class SplitDomainTest extends TestCase
{
    use DatabaseTransactions;

    private const WEB = 'http://www.egati.test';

    private const ADMIN = 'http://admin.egati.test';

    protected function setUp(): void
    {
        parent::setUp();
        HomeBlock::query()->where('code', 'like', 'seo%')->delete();
        HomeContent::flush();
    }

    /**
     * Turn the split on, with the hosts as they are written in .env.
     */
    private function split(string $web = 'www.egati.test', string $admin = 'admin.egati.test'): void
    {
        config(['surface.web_host' => $web, 'surface.admin_host' => $admin]);
    }

    private function signIn(): void
    {
        $user = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $user->_token])->actingAs($user);
    }

    public function test_without_the_split_every_host_serves_everything(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/th')->assertOk();
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin', false)->assertSee('Disallow: /login', false)->assertSee('Sitemap:', false);
        $this->get('/sitemap.xml')->assertOk();
        $this->get('/admin')->assertRedirectContains('/login');
        $this->get('/')->assertRedirect('/th');
        $this->get('/login')->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_one_host_alone_does_not_turn_the_split_on(): void
    {
        config(['surface.web_host' => 'www.egati.test', 'surface.admin_host' => '']);
        $this->get('http://other.test/login')->assertOk();
        $this->get('http://other.test/th')->assertOk();

        config(['surface.web_host' => '', 'surface.admin_host' => 'admin.egati.test']);
        $this->get('http://other.test/login')->assertOk();
        $this->get('http://other.test/th')->assertOk();
    }

    public function test_the_same_host_for_both_sides_does_not_turn_the_split_on(): void
    {
        $this->split('same.test', 'same.test');

        $this->get('http://same.test/login')->assertOk();
        $this->get('http://same.test/th')->assertOk();
    }

    public function test_the_login_page_is_only_on_the_back_office_host(): void
    {
        $this->split();

        $this->get(self::ADMIN.'/login')->assertOk();
        $this->get(self::WEB.'/login')->assertNotFound();
        $this->post(self::WEB.'/login', ['email' => 'a@example.com', 'password' => 'secret'])->assertNotFound();
        $this->post(self::WEB.'/logout')->assertNotFound();
        $this->get(self::WEB.'/lang/en')->assertNotFound();
        $this->get(self::ADMIN.'/lang/en')->assertRedirect();
    }

    public function test_the_front_office_pages_are_only_on_the_front_office_host(): void
    {
        $this->split();

        $this->get(self::WEB.'/th')->assertOk();
        $this->get(self::WEB.'/en/about')->assertOk();
        $this->get(self::ADMIN.'/th')->assertNotFound();
        $this->get(self::ADMIN.'/en/about')->assertNotFound();
    }

    public function test_the_wrong_host_gets_a_404_and_not_the_login_redirect(): void
    {
        $this->split();

        // Signed out: the back office host sends you to the login page, the front office host pretends there is nothing
        $this->get(self::ADMIN.'/admin')->assertRedirectContains('/login');
        $this->get(self::WEB.'/admin')->assertNotFound();
        $this->get(self::WEB.'/admin/news')->assertNotFound();
    }

    public function test_a_signed_in_user_reaches_the_back_office_only_on_its_host(): void
    {
        $this->split();
        $this->signIn();

        $this->get(self::ADMIN.'/admin')->assertOk();
        $this->get(self::WEB.'/admin')->assertNotFound();
        $this->get(self::WEB.'/admin/profile')->assertNotFound();
    }

    public function test_an_unknown_host_gets_a_404_everywhere(): void
    {
        $this->split();

        $this->get('http://evil.test/th')->assertNotFound();
        $this->get('http://evil.test/login')->assertNotFound();
        $this->get('http://evil.test/')->assertNotFound();
        $this->get('http://evil.test/robots.txt')->assertNotFound();
        $this->get('http://evil.test/sitemap.xml')->assertNotFound();
    }

    public function test_the_root_goes_where_each_host_belongs(): void
    {
        $this->split();

        $this->get(self::WEB.'/')->assertRedirect('/th');
        $this->get(self::ADMIN.'/')->assertRedirectContains('/login');

        $this->signIn();
        $this->get(self::ADMIN.'/')->assertRedirectContains('/admin');
    }

    public function test_robots_txt_closes_the_back_office_and_leaves_the_front_office_open(): void
    {
        $this->split();

        $admin = $this->get(self::ADMIN.'/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $admin->assertSee('Disallow: /', false)->assertDontSee('Sitemap:', false)->assertDontSee('Allow:', false);

        $web = $this->get(self::WEB.'/robots.txt')->assertOk();
        // The only thing kept from crawlers is the counting link of the recruitment documents
        $web->assertSee('Allow: /', false)
            ->assertSee('Sitemap: '.self::WEB.'/sitemap.xml', false)
            ->assertSee('Disallow: /*/careers/documents/', false)
            ->assertDontSee('/admin', false)
            ->assertDontSee('/login', false);
        $this->assertSame(1, substr_count($web->getContent(), 'Disallow:'));
    }

    public function test_robots_txt_still_closes_the_front_office_when_indexing_is_off(): void
    {
        $this->split();
        HomeBlock::updateOrCreate(['code' => 'seo'], ['plain' => ['indexing' => '0']]);
        HomeContent::flush();

        $this->get(self::WEB.'/robots.txt')->assertOk()->assertSee('Disallow: /', false)->assertDontSee('Sitemap:', false);
    }

    public function test_the_sitemap_is_only_on_the_front_office_host(): void
    {
        $this->split();

        $this->get(self::WEB.'/sitemap.xml')->assertOk()->assertSee('<urlset', false)->assertSee('<loc>'.self::WEB.'/th</loc>', false);
        $this->get(self::ADMIN.'/sitemap.xml')->assertNotFound();
    }

    public function test_the_back_office_host_tells_search_engines_to_stay_away(): void
    {
        $this->split();

        $this->get(self::ADMIN.'/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get(self::ADMIN.'/robots.txt')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get(self::WEB.'/th')->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_two_ports_on_one_ip_are_two_sides(): void
    {
        $this->split('192.168.1.10:8000', '192.168.1.10:8001');

        $this->get('http://192.168.1.10:8000/th')->assertOk();
        $this->get('http://192.168.1.10:8000/login')->assertNotFound();
        $this->get('http://192.168.1.10:8001/login')->assertOk();
        $this->get('http://192.168.1.10:8001/th')->assertNotFound();
        $this->get('http://192.168.1.10:8002/th')->assertNotFound();
        $this->get('http://192.168.1.10/th')->assertNotFound();
    }

    public function test_localhost_names_on_one_port_are_two_sides(): void
    {
        $this->split('egati.localhost:8000', 'admin.egati.localhost:8000');

        $this->get('http://egati.localhost:8000/th')->assertOk();
        $this->get('http://admin.egati.localhost:8000/login')->assertOk();
        $this->get('http://admin.egati.localhost:8000/th')->assertNotFound();
        $this->get('http://egati.localhost:8000/login')->assertNotFound();
    }

    public function test_the_hosts_are_matched_without_regard_to_case_scheme_slash_or_default_port(): void
    {
        $this->split('https://WWW.Egati.test/', 'admin.egati.test:80');

        $this->get(self::WEB.'/th')->assertOk();
        $this->get('http://WWW.EGATI.TEST/th')->assertOk();
        $this->get(self::ADMIN.'/login')->assertOk();
        $this->get(self::WEB.'/login')->assertNotFound();
    }

    public function test_the_https_default_port_is_matched_too(): void
    {
        $this->split('www.egati.test:443', 'admin.egati.test:443');

        $this->get('https://www.egati.test/th')->assertOk();
        $this->get('https://admin.egati.test/login')->assertOk();
        $this->get('https://admin.egati.test/th')->assertNotFound();
    }

    public function test_files_of_the_public_disk_are_linked_by_path_so_they_follow_the_host(): void
    {
        $this->assertSame('/storage', config('filesystems.disks.public.url'));
        $this->assertSame('/storage/news/a.jpg', Storage::disk('public')->url('news/a.jpg'));
        $this->assertSame('/storage/news/a.jpg', web_file_url('news/a.jpg'));
    }

    public function test_the_share_image_is_a_full_address_on_the_front_office_host(): void
    {
        $this->split();

        $this->get(self::WEB.'/th');

        $this->assertSame(self::WEB.'/storage/news/a.jpg', Seo::absolute('/storage/news/a.jpg'));
        $this->assertSame('https://cdn.test/a.jpg', Seo::absolute('https://cdn.test/a.jpg'));
    }
}
