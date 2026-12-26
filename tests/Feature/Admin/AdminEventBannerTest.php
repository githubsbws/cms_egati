<?php

namespace Tests\Feature\Admin;

use App\Models\EventBanner;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Event banner (admin_menus id 2, Homepage): the home page announcement (a background image and an image in the middle
 * of the screen) and the time it is shown.
 */
class AdminEventBannerTest extends TestCase
{
    use DatabaseTransactions;

    protected Users $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        EventBanner::query()->delete();
        $this->admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $this->admin->_token])->actingAs($this->admin);
    }

    public function test_the_page_opens_and_nothing_shows_before_an_image_is_uploaded(): void
    {
        $this->get(route('admin.content.event_banner.edit'))->assertOk()->assertSee('name="show_until"', false)->assertSee('name="image"', false)->assertSee('name="center_image"', false);
        $this->get('/th')->assertOk()->assertDontSee('data-event-banner', false);
    }

    public function test_the_page_is_in_the_homepage_menu_and_no_longer_in_settings(): void
    {
        $page = $this->get(route('admin.content.event_banner.edit'))->assertOk();

        // Content menu (M05): the event banner is its first item and is called Homepage; the main menu keeps its own name
        $page->assertSee('align-middle">M05-01</span>', false)->assertSee('<title>Homepage', false)->assertSee('ระบบเนื้อหาหลัก')->assertSee(route('admin.content.event_banner.edit'), false);
        $this->assertSame('M05-01', collect(config('admin_menu'))->firstWhere('id', 2)['children'][0]['code']);
        $this->assertSame('event_banner', collect(config('admin_menu'))->firstWhere('id', 2)['children'][0]['key']);

        // The settings menu (M01) no longer lists it, and its other items close the gap
        $settings = collect(config('admin_menu'))->firstWhere('id', 5)['children'];
        $this->assertNotContains('event_banner', array_column($settings, 'key'));
        $this->assertSame(['M01-01', 'M01-02', 'M01-03', 'M01-04'], array_column($settings, 'code'));
        $this->assertFalse(Route::has('admin.settings.event_banner.edit'));
    }

    public function test_an_uploaded_banner_shows_on_the_home_page_in_the_set_window_in_thai_time(): void
    {
        $this->put(route('admin.content.event_banner.update'), [
            'image' => UploadedFile::fake()->image('banner.jpg', 800, 600),
            'show_from' => '2020-01-01T09:00',
            'show_until' => '2099-12-31T23:30',
        ])->assertRedirect(route('admin.content.event_banner.edit'));

        $banner = EventBanner::firstOrFail();
        $this->publicDisk()->assertExists($banner->image_path);
        $this->assertSame('2020-01-01 02:00:00', $banner->show_from->format('Y-m-d H:i:s'));
        $this->assertSame('2099-12-31 16:30:00', $banner->show_until->format('Y-m-d H:i:s'));
        $this->assertSame('showing', $banner->status());

        $this->get(route('admin.content.event_banner.edit'))->assertSee('2099-12-31T23:30', false);
        $this->get('/th')->assertOk()->assertSee('data-event-banner', false)->assertSee('data-banner-key="egati-event-banner-', false)->assertSee($banner->image_path, false)->assertSee('เข้าสู่เว็บไซต์')->assertSee('Enter Site');
        $this->get('/th/about')->assertDontSee('data-event-banner', false);
    }

    public function test_a_background_and_a_center_image_both_show_and_the_background_has_no_text_alternative_then(): void
    {
        $this->put(route('admin.content.event_banner.update'), [
            'image' => UploadedFile::fake()->image('background.jpg', 1920, 1080),
            'center_image' => UploadedFile::fake()->image('center.png', 512, 512),
        ])->assertSessionHasNoErrors();

        $banner = EventBanner::firstOrFail();
        $this->publicDisk()->assertExists([$banner->image_path, $banner->center_image_path]);
        $this->assertNotSame($banner->image_path, $banner->center_image_path);

        $home = $this->get('/th')->assertOk()->assertSee('memorial-landing__image', false)->assertSee('memorial-landing__center-image', false)
            ->assertSee($banner->image_path, false)->assertSee($banner->center_image_path, false);
        // The picture in the middle carries the message; the background is decoration
        $home->assertSee('class="memorial-landing__image" src="'.$banner->image_url.'" alt=""', false);
        $home->assertSee('class="memorial-landing__center-image" src="'.$banner->center_image_url.'" alt="ภาพประกาศของ EGATi"', false);
        // Both images are on the edit page
        $this->get(route('admin.content.event_banner.edit'))->assertSee($banner->image_url, false)->assertSee($banner->center_image_url, false);
    }

    public function test_a_banner_with_only_a_center_image_or_only_a_background_still_shows(): void
    {
        $this->put(route('admin.content.event_banner.update'), ['center_image' => UploadedFile::fake()->image('center.png', 512, 512)])->assertSessionHasNoErrors();
        $this->assertSame('showing', EventBanner::firstOrFail()->status());
        $this->get('/en')->assertOk()->assertSee('memorial-landing__center-image', false)->assertDontSee('memorial-landing__image', false);

        $this->put(route('admin.content.event_banner.update'), ['remove_center_image' => '1', 'image' => UploadedFile::fake()->image('bg.jpg', 1600, 900)])->assertSessionHasNoErrors();
        $this->assertNull(EventBanner::firstOrFail()->center_image_path);
        // Alone, the background keeps its text alternative like the single image used to
        $this->get('/en')->assertOk()->assertSee('memorial-landing__image', false)->assertDontSee('memorial-landing__center-image', false)->assertSee('alt="EGATi announcement"', false);
    }

    public function test_the_banner_is_hidden_before_it_starts_and_after_it_ends(): void
    {
        $this->put(route('admin.content.event_banner.update'), ['image' => UploadedFile::fake()->image('b.png'), 'show_from' => '2099-01-01T00:00']);
        $this->assertSame('upcoming', EventBanner::firstOrFail()->status());
        $this->get('/th')->assertDontSee('data-event-banner', false);

        $this->put(route('admin.content.event_banner.update'), ['show_from' => '2020-01-01T00:00', 'show_until' => '2020-01-02T00:00']);
        $this->assertSame('ended', EventBanner::firstOrFail()->status());
        $this->get('/th')->assertDontSee('data-event-banner', false);

        $this->put(route('admin.content.event_banner.update'), []);
        $this->assertNull(EventBanner::firstOrFail()->show_until);
        $this->get('/en')->assertSee('data-event-banner', false);
    }

    public function test_each_image_can_be_replaced_and_removed_on_its_own(): void
    {
        $this->put(route('admin.content.event_banner.update'), ['image' => UploadedFile::fake()->image('one.jpg'), 'center_image' => UploadedFile::fake()->image('c1.png')]);
        $first = EventBanner::firstOrFail();
        [$firstBackground, $firstCenter] = [$first->image_path, $first->center_image_path];

        // Replacing the background leaves the center image alone
        $this->put(route('admin.content.event_banner.update'), ['image' => UploadedFile::fake()->image('two.jpg')]);
        $second = EventBanner::firstOrFail();
        $this->assertNotSame($firstBackground, $second->image_path);
        $this->assertSame($firstCenter, $second->center_image_path);
        $this->publicDisk()->assertMissing($firstBackground);
        $this->publicDisk()->assertExists($firstCenter);
        $this->assertSame(1, EventBanner::count());

        // Replacing the center image leaves the background alone
        $this->put(route('admin.content.event_banner.update'), ['center_image' => UploadedFile::fake()->image('c2.png')]);
        $third = EventBanner::firstOrFail();
        $this->assertSame($second->image_path, $third->image_path);
        $this->assertNotSame($firstCenter, $third->center_image_path);
        $this->publicDisk()->assertMissing($firstCenter);

        // Removing one keeps the other showing; removing both stops the banner
        $this->put(route('admin.content.event_banner.update'), ['remove_image' => '1']);
        $this->assertNull(EventBanner::firstOrFail()->image_path);
        $this->publicDisk()->assertMissing($second->image_path);
        $this->assertSame('showing', EventBanner::firstOrFail()->status());

        $this->put(route('admin.content.event_banner.update'), ['remove_center_image' => '1']);
        $this->assertNull(EventBanner::firstOrFail()->center_image_path);
        $this->publicDisk()->assertMissing($third->center_image_path);
        $this->assertSame('none', EventBanner::firstOrFail()->status());
        $this->get('/th')->assertDontSee('data-event-banner', false);
    }

    public function test_invalid_input_is_refused(): void
    {
        $this->put(route('admin.content.event_banner.update'), ['show_from' => '2030-05-01T10:00', 'show_until' => '2030-05-01T09:00'])->assertSessionHasErrors('show_until');
        $this->put(route('admin.content.event_banner.update'), ['show_from' => 'tomorrow'])->assertSessionHasErrors('show_from');
        $this->put(route('admin.content.event_banner.update'), ['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('image');
        $this->put(route('admin.content.event_banner.update'), ['center_image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('center_image');
        $this->put(route('admin.content.event_banner.update'), ['center_image' => UploadedFile::fake()->create('big.png', 6000, 'image/png')])->assertSessionHasErrors('center_image');
        $this->assertSame(0, EventBanner::count());
    }

    public function test_the_background_can_be_up_to_10_mb_and_the_center_image_up_to_5_mb(): void
    {
        $page = $this->get(route('admin.content.event_banner.edit'))->assertOk();
        $page->assertSee('ไม่เกิน 10 MB')->assertSee('ไม่เกิน 5 MB');

        // A valid picture that reports 8 MB: fine as a background, too big as a center image
        $this->put(route('admin.content.event_banner.update'), ['image' => UploadedFile::fake()->image('bg.jpg', 100, 100)->size(8000)])->assertSessionHasNoErrors();
        $this->assertNotNull(EventBanner::firstOrFail()->image_path);
        $this->put(route('admin.content.event_banner.update'), ['center_image' => UploadedFile::fake()->image('c.png', 100, 100)->size(8000)])->assertSessionHasErrors('center_image');

        // Over 10 MB is refused even for the background
        $this->put(route('admin.content.event_banner.update'), ['image' => UploadedFile::fake()->image('huge.jpg', 100, 100)->size(11000)])->assertSessionHasErrors('image');
        $this->put(route('admin.content.event_banner.update'), ['center_image' => UploadedFile::fake()->image('ok.png', 100, 100)->size(4000)])->assertSessionHasNoErrors();
    }

    public function test_a_user_without_the_menu_is_refused(): void
    {
        $this->actingAs((new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => $this->admin->_token]));

        $this->get(route('admin.content.event_banner.edit'))->assertForbidden();
        $this->put(route('admin.content.event_banner.update'), [])->assertForbidden();
    }

    public function test_saving_is_recorded_under_the_homepage_menu_of_the_audit_log(): void
    {
        $this->put(route('admin.content.event_banner.update'), ['image' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('audit_logs', ['menu' => 'content', 'subject_type' => 'EventBanner', 'user_id' => $this->admin->id]);
    }
}
