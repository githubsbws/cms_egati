<?php

namespace Tests\Feature\Admin;

use App\Models\EventBanner;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Event banner (admin_menus id 5, Settings): the home page announcement image and the time it is shown.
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
        $this->get(route('admin.settings.event_banner.edit'))->assertOk()->assertSee('name="show_until"', false);
        $this->get('/th')->assertOk()->assertDontSee('data-event-banner', false);
    }

    public function test_an_uploaded_banner_shows_on_the_home_page_in_the_set_window_in_thai_time(): void
    {
        $this->put(route('admin.settings.event_banner.update'), [
            'image' => UploadedFile::fake()->image('banner.jpg', 800, 600),
            'show_from' => '2020-01-01T09:00',
            'show_until' => '2099-12-31T23:30',
        ])->assertRedirect(route('admin.settings.event_banner.edit'));

        $banner = EventBanner::firstOrFail();
        $this->publicDisk()->assertExists($banner->image_path);
        $this->assertSame('2020-01-01 02:00:00', $banner->show_from->format('Y-m-d H:i:s'));
        $this->assertSame('2099-12-31 16:30:00', $banner->show_until->format('Y-m-d H:i:s'));
        $this->assertSame('showing', $banner->status());

        $this->get(route('admin.settings.event_banner.edit'))->assertSee('2099-12-31T23:30', false);
        $this->get('/th')->assertOk()->assertSee('data-event-banner', false)->assertSee('data-banner-key="egati-event-banner-', false)->assertSee($banner->image_path, false)->assertSee('เข้าสู่เว็บไซต์')->assertSee('Enter Site');
        $this->get('/th/about')->assertDontSee('data-event-banner', false);
    }

    public function test_the_banner_is_hidden_before_it_starts_and_after_it_ends(): void
    {
        $this->put(route('admin.settings.event_banner.update'), ['image' => UploadedFile::fake()->image('b.png'), 'show_from' => '2099-01-01T00:00']);
        $this->assertSame('upcoming', EventBanner::firstOrFail()->status());
        $this->get('/th')->assertDontSee('data-event-banner', false);

        $this->put(route('admin.settings.event_banner.update'), ['show_from' => '2020-01-01T00:00', 'show_until' => '2020-01-02T00:00']);
        $this->assertSame('ended', EventBanner::firstOrFail()->status());
        $this->get('/th')->assertDontSee('data-event-banner', false);

        $this->put(route('admin.settings.event_banner.update'), []);
        $this->assertNull(EventBanner::firstOrFail()->show_until);
        $this->get('/en')->assertSee('data-event-banner', false);
    }

    public function test_the_image_can_be_replaced_and_removed(): void
    {
        $this->put(route('admin.settings.event_banner.update'), ['image' => UploadedFile::fake()->image('one.jpg')]);
        $first = EventBanner::firstOrFail()->image_path;

        $this->put(route('admin.settings.event_banner.update'), ['image' => UploadedFile::fake()->image('two.jpg')]);
        $second = EventBanner::firstOrFail()->image_path;
        $this->assertNotSame($first, $second);
        $this->publicDisk()->assertMissing($first);
        $this->assertSame(1, EventBanner::count());

        $this->put(route('admin.settings.event_banner.update'), ['remove_image' => '1']);
        $this->assertNull(EventBanner::firstOrFail()->image_path);
        $this->publicDisk()->assertMissing($second);
        $this->get('/th')->assertDontSee('data-event-banner', false);
    }

    public function test_invalid_input_is_refused(): void
    {
        $this->put(route('admin.settings.event_banner.update'), ['show_from' => '2030-05-01T10:00', 'show_until' => '2030-05-01T09:00'])->assertSessionHasErrors('show_until');
        $this->put(route('admin.settings.event_banner.update'), ['show_from' => 'tomorrow'])->assertSessionHasErrors('show_from');
        $this->put(route('admin.settings.event_banner.update'), ['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('image');
        $this->assertSame(0, EventBanner::count());
    }

    public function test_a_user_without_the_menu_is_refused(): void
    {
        $this->actingAs((new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => $this->admin->_token]));

        $this->get(route('admin.settings.event_banner.edit'))->assertForbidden();
        $this->put(route('admin.settings.event_banner.update'), [])->assertForbidden();
    }
}
