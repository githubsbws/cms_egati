<?php

namespace Tests\Feature\Admin;

use App\Helpers\HomeContent;
use App\Models\ContactMessage;
use App\Models\HomeBlock;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Contact (admin_menus id 9): company details and complaint email of the contact page, and the messages already received.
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

    protected function storedMessage(): ContactMessage
    {
        return ContactMessage::create(['name' => 'Somchai Jaidee', 'email' => 'somchai@example.com', 'phone' => '081-234-5678', 'organization' => 'ACME', 'topic' => 'business', 'message' => 'Hello team', 'locale' => 'th']);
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

    public function test_the_contact_form_endpoint_is_gone(): void
    {
        $this->post('/en/contact', ['name' => 'A', 'email' => 'a@example.com', 'topic' => 'general', 'message' => 'Hi'])->assertStatus(405);
        $this->assertSame(0, ContactMessage::where('email', 'a@example.com')->count());
    }

    public function test_admin_reads_and_deletes_messages(): void
    {
        $message = $this->storedMessage();

        $this->signIn();
        $this->get(route('admin.contact.messages.index'))->assertOk()->assertSee('somchai@example.com');
        $this->get(route('admin.contact.messages.index', ['unread' => 1, 'topic' => 'business', 'q' => 'ACME']))->assertOk()->assertSee('somchai@example.com');

        $this->get(route('admin.contact.messages.show', $message))->assertOk()->assertSee('Somchai Jaidee');
        $this->assertNotNull($message->fresh()->read_at);
        $this->get(route('admin.contact.messages.index', ['unread' => 1]))->assertDontSee('somchai@example.com');

        $this->delete(route('admin.contact.messages.destroy', $message))->assertRedirect(route('admin.contact.messages.index'));
        $this->assertSoftDeleted($message);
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

        $this->get(route('admin.contact.messages.index'))->assertForbidden();
        $this->get(route('admin.contact.info.edit'))->assertForbidden();
    }
}
