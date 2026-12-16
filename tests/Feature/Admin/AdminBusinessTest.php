<?php

namespace Tests\Feature\Admin;

use App\Models\Business;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Our business (admin_menus id 12): the businesses on /business and their pages.
 */
class AdminBusinessTest extends TestCase
{
    use DatabaseTransactions;

    protected Users $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $this->admin->_token])->actingAs($this->admin);
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(array $override = []): array
    {
        return array_replace_recursive([
            'slug' => 'test-wind', 'theme' => 'sun', 'code' => 'vn', 'short' => 'TEST WIND', 'value' => '120', 'source_url' => 'https://example.com/wind',
            'is_active' => '1',
            'translations' => [
                'th' => ['name' => 'ลมทดสอบ', 'country' => 'เวียดนาม', 'type' => 'พลังงานลม', 'unit' => 'MW · กำลังผลิต', 'copy' => 'ข้อความ <b>ทดสอบ</b>', 'facts' => [['label' => 'ประเภท', 'value' => 'ลม'], ['label' => '', 'value' => '']]],
                'en' => ['name' => 'Test Wind', 'country' => 'Vietnam', 'type' => 'Wind', 'unit' => 'MW · capacity', 'copy' => 'Overview text', 'facts' => [['label' => 'Type', 'value' => 'Wind']]],
            ],
        ], $override);
    }

    public function test_the_seeded_businesses_show_on_the_list_and_their_pages_in_both_languages(): void
    {
        $this->get('/th/business')->assertOk()->assertSee('น้ำเงี้ยบ')->assertSee('Hou Ju Energy Technology Corporation')->assertSee('Adaro');
        // The database is shared, so the count is read from it and not fixed at the three seeded businesses
        $this->get('/en/business')->assertOk()->assertSee('Nam Ngiep 1 Power Company Limited')->assertSee('Showing '.Business::active()->count().' businesses');
        $this->get('/en/business/namngiep')->assertOk()->assertSee('291 MW')->assertSee('Explore our other businesses');
        $this->get('/th/business/houju')->assertOk()->assertSee('Yuan-Yu Solar Energy')->assertSee('MP Energy');
        $this->get('/th/business/unknown')->assertNotFound();
    }

    public function test_admin_creates_edits_hides_and_deletes_a_business(): void
    {
        $this->get(route('admin.business.index'))->assertOk()->assertSee('/business/namngiep');
        $this->get(route('admin.business.create'))->assertOk();

        $activeBefore = Business::active()->count();
        $lastOrder = (int) Business::max('sort_order');
        $this->post(route('admin.business.store'), $this->payload() + ['image' => UploadedFile::fake()->image('wind.jpg')])->assertRedirect(route('admin.business.index'));
        $business = Business::where('slug', 'test-wind')->firstOrFail();
        $this->assertSame('VN', $business->code);
        $this->assertSame($lastOrder + 1, $business->sort_order);
        $this->assertStringStartsWith('business/', $business->image_path);
        $this->assertSame('ข้อความ ทดสอบ', $business->translation('th')->copy);
        $this->assertCount(1, $business->translation('th')->facts);

        $this->get('/en/business')->assertSee('Test Wind')->assertSee('Showing '.($activeBefore + 1).' businesses');
        $this->get('/en/business/test-wind')->assertOk()->assertSee('Overview text')->assertSee('Vietnam');

        $this->get(route('admin.business.edit', $business))->assertOk()->assertSee('ลมทดสอบ');
        $this->put(route('admin.business.update', $business), array_diff_key($this->payload(['value' => '130', 'translations' => ['en' => ['name' => '']]]), ['slug' => 1]))->assertRedirect(route('admin.business.index'));
        $business->refresh()->load('translations');
        $this->assertSame('130', $business->value);
        $this->assertNull($business->translation('en'));
        $this->get('/en/business/test-wind')->assertOk()->assertSee('ลมทดสอบ');

        $this->patch(route('admin.business.toggle', $business))->assertRedirect();
        $this->get('/en/business/test-wind')->assertNotFound();

        $this->delete(route('admin.business.destroy', $business))->assertRedirect(route('admin.business.index'));
        $this->assertSoftDeleted($business);
    }

    public function test_businesses_can_be_reordered(): void
    {
        $first = Business::ordered()->first();
        $this->post(route('admin.business.move', $first), ['direction' => 'down'])->assertRedirect();

        $this->assertSame(2, $first->fresh()->sort_order);
    }

    public function test_invalid_input_is_refused(): void
    {
        $this->post(route('admin.business.store'), $this->payload(['slug' => 'Bad Slug!', 'theme' => 'fire', 'code' => '1', 'source_url' => 'javascript:alert(1)']))
            ->assertSessionHasErrors(['slug', 'theme', 'code', 'source_url']);
        $this->post(route('admin.business.store'), $this->payload(['slug' => 'namngiep']))->assertSessionHasErrors('slug');
        $this->post(route('admin.business.store'), $this->payload(['translations' => ['th' => ['name' => '']]]))->assertSessionHasErrors('translations.th.name');
        $this->put(route('admin.business.update', Business::firstOrFail()), $this->payload())->assertSessionHasErrors('slug');
    }

    public function test_a_user_without_the_menu_is_refused(): void
    {
        $this->withSession(['session_token' => $this->admin->_token])->actingAs((new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => $this->admin->_token]));

        $this->get(route('admin.business.index'))->assertForbidden();
        $this->post(route('admin.business.store'), $this->payload())->assertForbidden();
    }
}
