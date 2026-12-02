<?php

namespace Tests\Feature\Admin;

use App\Helpers\HomeContent;
use App\Models\ContactMessage;
use App\Models\HomeBlock;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Contact (admin_menus id 9): company details of the contact page, and the messages sent from its form.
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

    /**
     * @return array<string, string>
     */
    protected function validForm(): array
    {
        return ['name' => '  Somchai   Jaidee ', 'email' => 'somchai@example.com', 'phone' => '081-234-5678', 'organization' => 'ACME', 'topic' => 'business', 'message' => "Hello\n<script>alert(1)</script>team"];
    }

    public function test_the_contact_page_shows_the_default_details_in_both_languages(): void
    {
        $this->get('/th/contact')->assertOk()->assertSee('02-436-6905')->assertSee('name="website"', false)->assertSee('บางกรวย');
        $this->get('/en/contact')->assertOk()->assertSee('Bang Kruai')->assertSee('EGAT International Co., Ltd.');
    }

    public function test_the_form_saves_a_message_and_strips_markup(): void
    {
        $this->post('/en/contact', $this->validForm())->assertRedirect(url('/en/contact').'#ct-enquiry')->assertSessionHas('contact_sent');

        $message = ContactMessage::where('email', 'somchai@example.com')->sole();
        $this->assertSame('Somchai Jaidee', $message->name);
        $this->assertSame('en', $message->locale);
        $this->assertStringNotContainsString('<script>', $message->message);
        $this->assertNull($message->read_at);
        $this->get('/en/contact')->assertOk();
    }

    public function test_an_invalid_form_is_refused_and_a_filled_honeypot_stores_nothing(): void
    {
        $this->post('/th/contact', ['name' => '', 'email' => 'bad', 'topic' => 'x', 'message' => ''])->assertSessionHasErrors(['name', 'email', 'topic', 'message']);
        $this->assertSame(0, ContactMessage::count());

        $this->post('/th/contact', $this->validForm() + ['website' => 'http://spam.test'])->assertSessionHasNoErrors();
        $this->assertSame(0, ContactMessage::where('email', 'somchai@example.com')->count());
    }

    public function test_admin_reads_and_deletes_messages(): void
    {
        $this->post('/th/contact', $this->validForm());
        $message = ContactMessage::where('email', 'somchai@example.com')->sole();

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
        $this->get(route('admin.contact.info.edit'))->assertOk()->assertSee('blocks[contact][plain][phone]', false);

        $this->put(route('admin.contact.info.update'), ['blocks' => ['contact' => [
            'texts' => ['en' => ['company' => 'EGATi Test Co.', 'address' => "1 Test Road\nBangkok"]],
            'plain' => ['phone' => '02 111 2222', 'maps_url' => 'https://maps.example.com/x'],
        ]]])->assertRedirect(route('admin.contact.info.edit'));

        $this->get('/en/contact')->assertSee('EGATi Test Co.')->assertSee('1 Test Road<br />', false)->assertSee('tel:021112222', false)->assertSee('https://maps.example.com/x', false);

        $this->put(route('admin.contact.info.update'), ['blocks' => ['contact' => ['plain' => ['phone' => 'abc']]]])->assertSessionHasErrors('blocks.contact.plain.phone');
    }

    public function test_a_user_without_the_menu_is_refused(): void
    {
        $this->withSession(['session_token' => $this->admin->_token])->actingAs((new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => $this->admin->_token]));

        $this->get(route('admin.contact.messages.index'))->assertForbidden();
        $this->get(route('admin.contact.info.edit'))->assertForbidden();
    }
}
