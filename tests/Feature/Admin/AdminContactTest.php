<?php

namespace Tests\Feature\Admin;

use App\Helpers\HomeContent;
use App\Models\HomeBlock;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Contact (admin_menus id 9): company details and complaint email of the contact page.
 */
class AdminContactTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        HomeBlock::query()->where('code', 'contact')->delete();
        HomeContent::flush();
        $this->admin = Users::where('superuser', 1)->firstOrFail();
    }

    protected Users $admin;

    protected function signIn(): void
    {
        $this->withSession(['session_token' => $this->admin->_token])->actingAs($this->admin);
    }

    public function test_the_contact_page_shows_the_default_details_in_both_languages(): void
    {
        $this->get('/th/contact')->assertOk()->assertSee('02-436-6905')->assertSee('บางกรวย');
        $this->get('/en/contact')->assertOk()->assertSee('Bang Kruai')->assertSee('EGAT International Co., Ltd.');
    }

    public function test_the_contact_page_has_no_form_and_shows_the_complaint_email(): void
    {
        foreach (['/th/contact', '/en/contact'] as $path) {
            $this->get($path)->assertOk()->assertDontSee('<form', false)->assertDontSee('name="website"', false)
                ->assertSee('ct-complaint', false)->assertSee('mailto:whistleblowing@egati.co.th', false)->assertSee('whistleblowing@egati.co.th');
        }
        $this->get('/th/contact')->assertSee('แจ้งข้อร้องเรียน');
    }

    public function test_the_contact_form_and_the_message_inbox_are_gone(): void
    {
        $this->post('/en/contact', ['name' => 'A', 'email' => 'a@example.com', 'topic' => 'general', 'message' => 'Hi'])->assertStatus(405);

        foreach (['index', 'show', 'destroy'] as $action) {
            $this->assertFalse(Route::has("admin.contact.messages.{$action}"), $action);
        }
        $this->assertFalse(class_exists('App\\Models\\ContactMessage'));
    }

    public function test_contact_details_are_edited_and_shown_on_the_page(): void
    {
        $this->signIn();
        $this->get(route('admin.contact.info.edit'))->assertOk()->assertSee('blocks[contact][plain][phone]', false)->assertSee('blocks[contact][plain][complaint_email]', false);

        $this->put(route('admin.contact.info.update'), ['blocks' => ['contact' => [
            'texts' => ['en' => ['company' => 'EGATi Test Co.', 'address' => "1 Test Road\nBangkok"]],
            'plain' => ['phone' => '02 111 2222', 'maps_url' => 'https://maps.example.com/x', 'complaint_email' => 'report@example.com'],
        ]]])->assertRedirect(route('admin.contact.info.edit'));

        $this->get('/en/contact')->assertSee('EGATi Test Co.')->assertSee('1 Test Road<br />', false)->assertSee('tel:021112222', false)->assertSee('https://maps.example.com/x', false)->assertSee('mailto:report@example.com', false);

        $this->put(route('admin.contact.info.update'), ['blocks' => ['contact' => ['plain' => ['phone' => 'abc']]]])->assertSessionHasErrors('blocks.contact.plain.phone');
        $this->put(route('admin.contact.info.update'), ['blocks' => ['contact' => ['plain' => ['complaint_email' => 'not an email']]]])->assertSessionHasErrors('blocks.contact.plain.complaint_email');
    }

    public function test_a_user_without_the_menu_is_refused(): void
    {
        $this->withSession(['session_token' => $this->admin->_token])->actingAs((new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => $this->admin->_token]));

        $this->get(route('admin.contact.info.edit'))->assertForbidden();
    }
}
