<?php

namespace Tests\Feature\Admin;

use App\Models\OrgChart;
use App\Models\OrgGroup;
use App\Models\OrgMember;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Runs on the real PostgreSQL connection and rolls back every test (see AdminNewsTest).
 */
class AdminOrganizationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $admin->_token])->actingAs($admin);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    protected function memberPayload(int $groupId, array $override = []): array
    {
        return array_replace_recursive([
            'group_id' => $groupId,
            'is_active' => 1,
            'translations' => [
                'th' => ['name' => 'Test Person TH', 'role' => 'Director TH'],
                'en' => ['name' => 'Test Person', 'role' => 'Director'],
            ],
        ], $override);
    }

    public function test_pages_load(): void
    {
        foreach (['board', 'management'] as $section) {
            $this->get(route("admin.organization.{$section}.index"))->assertOk();
            $this->get(route("admin.organization.{$section}.members.create"))->assertOk();
        }
        $this->get(route('admin.organization.board.groups.create'))->assertOk();
        $this->get(route('admin.organization.chart.index'))->assertOk();
    }

    public function test_imported_board_has_people_and_committees_in_tabs(): void
    {
        $this->get(route('admin.organization.board.index'))->assertOk()->assertSee('?group=audit', false);
        $this->get(route('admin.organization.board.index', ['group' => 'audit']))->assertOk();
    }

    public function test_member_can_be_added_edited_and_deleted_with_a_photo(): void
    {
        $group = OrgGroup::where('code', 'management')->firstOrFail();

        $this->post(route('admin.organization.management.members.store'), $this->memberPayload($group->id, [
            'photo' => UploadedFile::fake()->image('p.png'),
        ]))->assertRedirect(route('admin.organization.management.index', ['group' => 'management']));

        $member = OrgMember::where('group_id', $group->id)->latest('id')->firstOrFail();
        $this->assertSame('Test Person', $member->translation('en')->name);
        $this->assertStringStartsWith('organization/', $member->photo_path);

        $this->get(route('admin.organization.management.members.edit', $member))->assertOk()->assertSee('Test Person');

        $this->put(route('admin.organization.management.members.update', $member), $this->memberPayload($group->id, [
            'translations' => ['en' => ['name' => '']],
            'remove_photo' => 1,
        ]))->assertRedirect();
        $member->refresh()->load('translations');
        $this->assertNull($member->translation('en'));
        $this->assertNull($member->photo_path);

        $this->delete(route('admin.organization.management.members.destroy', $member))->assertRedirect();
        $this->assertSoftDeleted('org_members', ['id' => $member->id]);
    }

    public function test_default_language_name_and_role_are_required(): void
    {
        $group = OrgGroup::where('code', 'management')->firstOrFail();

        $this->post(route('admin.organization.management.members.store'), $this->memberPayload($group->id, ['translations' => ['th' => ['name' => '', 'role' => '']]]))
            ->assertSessionHasErrors(['translations.th.name', 'translations.th.role']);
    }

    /**
     * A committee of its own with three people A, B, C added in that order, so the test does not depend on the imported data.
     *
     * @return array{0: OrgGroup, 1: array<string, OrgMember>}
     */
    protected function committeeWithThreePeople(): array
    {
        $group = OrgGroup::create(['code' => 'order-test', 'type' => 'committee', 'sort_order' => (int) OrgGroup::max('sort_order') + 1, 'is_active' => true]);
        $group->translations()->create(['locale' => 'th', 'name' => 'Order committee TH']);

        $people = [];
        foreach (['A', 'B', 'C'] as $letter) {
            $this->post(route('admin.organization.board.members.store'), $this->memberPayload($group->id, ['translations' => [
                'th' => ['name' => "Order {$letter} TH", 'role' => 'Role'],
                'en' => ['name' => "Order {$letter}", 'role' => 'Role'],
            ]]))->assertRedirect();
            $people[$letter] = OrgMember::where('group_id', $group->id)->latest('id')->firstOrFail();
        }

        return [$group, $people];
    }

    /**
     * @return array<int, string>
     */
    protected function orderOf(OrgGroup $group): array
    {
        return $group->members()->with('translations')->get()->map(fn (OrgMember $member): string => substr((string) $member->translation('en')->name, -1))->all();
    }

    public function test_people_are_numbered_in_the_order_they_are_added_and_can_be_moved_up_and_down(): void
    {
        [$group, $people] = $this->committeeWithThreePeople();
        $this->assertSame(['A', 'B', 'C'], $this->orderOf($group));
        $this->assertSame([1, 2, 3], $group->members()->pluck('sort_order')->all());

        $this->get(route('admin.organization.board.index', ['group' => 'order-test']))->assertOk()
            ->assertSeeInOrder(['Order A TH', 'Order B TH', 'Order C TH'])
            ->assertSee(route('admin.organization.board.members.move', $people['B']), false);

        $this->post(route('admin.organization.board.members.move', $people['B']), ['direction' => 'up'])->assertRedirect(route('admin.organization.board.index', ['group' => 'order-test']));
        $this->assertSame(['B', 'A', 'C'], $this->orderOf($group));

        // The first person cannot go higher and the last cannot go lower: nothing changes
        $this->post(route('admin.organization.board.members.move', $people['B']), ['direction' => 'up'])->assertRedirect();
        $this->post(route('admin.organization.board.members.move', $people['C']), ['direction' => 'down'])->assertRedirect();
        $this->assertSame(['B', 'A', 'C'], $this->orderOf($group));

        $this->post(route('admin.organization.board.members.move', $people['A']), ['direction' => 'down'])->assertRedirect();
        $this->assertSame(['B', 'C', 'A'], $this->orderOf($group));
        $this->assertSame([1, 2, 3], $group->members()->pluck('sort_order')->all());

        $this->get(route('admin.organization.board.index', ['group' => 'order-test']))->assertSeeInOrder(['Order B TH', 'Order C TH', 'Order A TH']);
    }

    public function test_the_website_lists_the_people_in_the_order_set_in_the_back_office(): void
    {
        [, $people] = $this->committeeWithThreePeople();
        $this->post(route('admin.organization.board.members.move', $people['C']), ['direction' => 'up'])->assertRedirect();
        $this->post(route('admin.organization.board.members.move', $people['C']), ['direction' => 'up'])->assertRedirect();

        $this->get('/en/about/board?committee=order-test')->assertOk()->assertSeeInOrder(['Order C', 'Order A', 'Order B']);
    }

    public function test_deleting_a_person_closes_the_gap_in_the_numbers(): void
    {
        [$group, $people] = $this->committeeWithThreePeople();

        $this->delete(route('admin.organization.board.members.destroy', $people['B']))->assertRedirect();

        $this->assertSame(['A', 'C'], $this->orderOf($group));
        $this->assertSame([1, 2], $group->members()->pluck('sort_order')->all());
    }

    public function test_a_person_moved_to_another_group_goes_last_there_and_the_old_group_is_renumbered(): void
    {
        [$group, $people] = $this->committeeWithThreePeople();
        $other = OrgGroup::create(['code' => 'order-test-2', 'type' => 'committee', 'sort_order' => (int) OrgGroup::max('sort_order') + 1, 'is_active' => true]);
        $other->translations()->create(['locale' => 'th', 'name' => 'Other committee TH']);
        $this->post(route('admin.organization.board.members.store'), $this->memberPayload($other->id, ['translations' => ['en' => ['name' => 'Order X', 'role' => 'Role']]]))->assertRedirect();

        $this->put(route('admin.organization.board.members.update', $people['A']), $this->memberPayload($other->id, ['translations' => ['en' => ['name' => 'Order A']]]))->assertRedirect();

        $this->assertSame(['X', 'A'], $this->orderOf($other));
        $this->assertSame([1, 2], $other->members()->pluck('sort_order')->all());
        $this->assertSame(['B', 'C'], $this->orderOf($group));
        $this->assertSame([1, 2], $group->members()->pluck('sort_order')->all());
    }

    public function test_a_page_cannot_move_people_of_the_other_page_and_the_direction_is_checked(): void
    {
        $managementMember = OrgMember::where('group_id', OrgGroup::where('code', 'management')->value('id'))->firstOrFail();
        $before = $managementMember->sort_order;

        $this->post(route('admin.organization.board.members.move', $managementMember), ['direction' => 'down'])->assertNotFound();
        $this->assertSame($before, $managementMember->fresh()->sort_order);

        $this->post(route('admin.organization.management.members.move', $managementMember), ['direction' => 'sideways'])->assertSessionHasErrors('direction');
        $this->post(route('admin.organization.management.members.move', $managementMember), [])->assertSessionHasErrors('direction');
    }

    public function test_a_page_cannot_touch_groups_of_the_other_page(): void
    {
        $board = OrgGroup::where('code', 'board')->firstOrFail();
        $managementMember = OrgMember::where('group_id', OrgGroup::where('code', 'management')->value('id'))->firstOrFail();

        $this->post(route('admin.organization.management.members.store'), $this->memberPayload($board->id))->assertNotFound();
        $this->get(route('admin.organization.board.members.edit', $managementMember))->assertNotFound();
        $this->get(route('admin.organization.management.groups.create'))->assertNotFound();
    }

    public function test_a_group_can_be_hidden_and_shown_again_and_a_hidden_one_is_not_on_the_website(): void
    {
        $management = OrgGroup::where('code', 'management')->firstOrFail();
        $board = OrgGroup::where('code', 'board')->firstOrFail();

        $this->patch(route('admin.organization.management.groups.toggle', $management))->assertRedirect();
        $this->assertFalse($management->fresh()->is_active);
        $this->get('/th/about/management')->assertNotFound();

        $this->patch(route('admin.organization.management.groups.toggle', $management))->assertRedirect();
        $this->assertTrue($management->fresh()->is_active);
        $this->get('/th/about/management')->assertOk();

        $this->patch(route('admin.organization.board.groups.toggle', $board))->assertRedirect();
        $this->get('/th/about/board?committee=audit')->assertOk()->assertDontSee('value="board"', false);
        $this->get(route('admin.organization.board.index', ['group' => 'board']))->assertOk()->assertSee(__('admin/organization.group_hidden'));

        // Saving the edit form keeps the shown / hidden state
        $names = ['th' => 'บอร์ด', 'en' => 'Board'];
        $this->put(route('admin.organization.board.groups.update', $board), ['names' => $names, 'sort_order' => $board->sort_order])->assertRedirect();
        $this->assertFalse($board->fresh()->is_active);
    }

    public function test_a_page_cannot_toggle_a_group_of_the_other_page(): void
    {
        $board = OrgGroup::where('code', 'board')->firstOrFail();

        $this->patch(route('admin.organization.management.groups.toggle', $board))->assertNotFound();
        $this->assertTrue($board->fresh()->is_active);
    }

    public function test_group_order_starts_at_one_and_an_empty_order_goes_last(): void
    {
        foreach ([0, -1] as $bad) {
            $this->post(route('admin.organization.board.groups.store'), ['names' => ['th' => 'Order TH', 'en' => 'Order check'], 'sort_order' => $bad, 'is_active' => 1])
                ->assertSessionHasErrors('sort_order');
        }

        $last = (int) OrgGroup::max('sort_order');
        $this->post(route('admin.organization.board.groups.store'), ['names' => ['th' => 'Order TH', 'en' => 'Order check'], 'is_active' => 1])->assertRedirect();
        $this->assertSame($last + 1, OrgGroup::where('type', 'committee')->latest('id')->firstOrFail()->sort_order);
    }

    public function test_group_order_cannot_repeat_the_number_of_another_group_of_the_board(): void
    {
        $taken = (int) OrgGroup::forSection('board')->orderBy('sort_order')->value('sort_order');
        $names = ['th' => 'Repeat TH', 'en' => 'Repeat check'];

        $this->post(route('admin.organization.board.groups.store'), ['names' => $names, 'sort_order' => $taken, 'is_active' => 1])->assertSessionHasErrors('sort_order');

        $free = (int) OrgGroup::forSection('board')->max('sort_order') + 1;
        $this->post(route('admin.organization.board.groups.store'), ['names' => $names, 'sort_order' => $free, 'is_active' => 1])->assertRedirect();
        $group = OrgGroup::where('type', 'committee')->where('sort_order', $free)->firstOrFail();

        // Its own number is fine when it is saved again; another group's number is not
        $this->put(route('admin.organization.board.groups.update', $group), ['names' => $names, 'sort_order' => $free, 'is_active' => 1])->assertRedirect();
        $this->put(route('admin.organization.board.groups.update', $group), ['names' => $names, 'sort_order' => $taken, 'is_active' => 1])->assertSessionHasErrors('sort_order');
    }

    public function test_committee_can_be_created_with_a_document_and_deleted_when_empty(): void
    {
        $this->post(route('admin.organization.board.groups.store'), [
            'names' => ['th' => 'Committee TH', 'en' => 'Test Committee'],
            'sort_order' => 9,
            'is_active' => 1,
            'document' => UploadedFile::fake()->create('order.pdf', 20, 'application/pdf'),
        ])->assertRedirect();

        $group = OrgGroup::where('type', 'committee')->where('sort_order', 9)->latest('id')->firstOrFail();
        $this->assertSame('committee', $group->type);
        $this->assertStringStartsWith('organization/documents/', $group->document_path);

        $this->delete(route('admin.organization.board.groups.destroy', $group))->assertRedirect(route('admin.organization.board.index'));
        $this->assertDatabaseMissing('org_groups', ['id' => $group->id]);
    }

    public function test_main_groups_and_committees_with_people_cannot_be_deleted(): void
    {
        $board = OrgGroup::where('code', 'board')->firstOrFail();
        $audit = OrgGroup::where('code', 'audit')->firstOrFail();

        $this->delete(route('admin.organization.board.groups.destroy', $board))->assertSessionHasErrors();
        $this->delete(route('admin.organization.board.groups.destroy', $audit))->assertSessionHasErrors();
        $this->assertDatabaseHas('org_groups', ['id' => $audit->id]);
    }

    public function test_chart_can_be_uploaded_per_language_and_falls_back_to_the_default(): void
    {
        $this->post(route('admin.organization.chart.store', 'en'), ['image' => UploadedFile::fake()->image('chart.png')])->assertRedirect();
        $this->assertStringStartsWith('organization/', OrgChart::find('en')->image_path);
        $this->assertNotNull(OrgChart::imageFor('en'));

        $this->delete(route('admin.organization.chart.destroy', 'en'))->assertRedirect();
        $this->assertNull(OrgChart::find('en'));
        $this->assertSame(OrgChart::imageFor('th'), OrgChart::imageFor('en'));
    }

    public function test_chart_rejects_non_images(): void
    {
        $this->post(route('admin.organization.chart.store', 'th'), ['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('image');
    }
}
