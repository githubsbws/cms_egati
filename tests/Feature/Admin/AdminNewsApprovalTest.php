<?php

namespace Tests\Feature\Admin;

use App\Helpers\PermissionHelper;
use App\Models\Post;
use App\Models\PostTranslation;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ReflectionProperty;
use Tests\TestCase;

/**
 * News approval: a writer saves drafts and sends them for approval, an approver (menu 16) publishes or sends them back,
 * and both can preview. Runs on the real PostgreSQL connection and rolls back every test.
 */
class AdminNewsApprovalTest extends TestCase
{
    use DatabaseTransactions;

    private const WRITER_MENUS = [8];

    private const APPROVER_MENUS = [8, Post::APPROVE_MENU_ID];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        $this->setAllowedMenus(null);
        parent::tearDown();
    }

    private function setAllowedMenus(?array $menuIds): void
    {
        (new ReflectionProperty(PermissionHelper::class, 'allowedMenuIds'))->setValue(null, $menuIds);
    }

    /**
     * Sign in as a group member who has these main menus (not a superuser).
     *
     * @param  array<int, int>  $menuIds
     */
    private function actAs(array $menuIds, int $id = 999999): void
    {
        $user = (new Users)->forceFill(['id' => $id, 'superuser' => 0, 'group_id' => 2, '_token' => Users::where('superuser', 1)->firstOrFail()->_token]);
        $this->setAllowedMenus($menuIds);
        $this->withSession(['session_token' => $user->_token])->actingAs($user);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $action, array $override = []): array
    {
        return array_replace_recursive([
            'action' => $action,
            'translations' => [
                'th' => ['title' => 'ข่าวรออนุมัติ', 'slug' => '', 'excerpt' => '', 'content' => '<p>เนื้อหา</p>'],
                'en' => ['title' => 'Approval flow news', 'slug' => '', 'excerpt' => '', 'content' => '<p>Body</p>'],
            ],
        ], $override);
    }

    private function writerPost(string $action): Post
    {
        $this->actAs(self::WRITER_MENUS);
        $this->post(route('admin.news.store'), $this->payload($action))->assertRedirect();

        return PostTranslation::where('locale', 'en')->where('slug', 'like', 'approval-flow-news%')->latest('id')->firstOrFail()->post;
    }

    public function test_the_approve_menu_exists_and_decides_who_is_an_approver(): void
    {
        $this->assertTrue(DB::table('admin_menus')->where('id', Post::APPROVE_MENU_ID)->where('active', 'y')->exists());

        $this->actAs(self::WRITER_MENUS);
        $this->assertFalse(PermissionHelper::canApproveNews());
        $this->actAs(self::APPROVER_MENUS);
        $this->assertTrue(PermissionHelper::canApproveNews());
    }

    public function test_a_writer_saves_a_draft_and_sends_it_for_approval_but_cannot_publish(): void
    {
        $draft = $this->writerPost('draft');
        $this->assertSame('draft', $draft->status);
        $this->assertNull($draft->submitted_at);

        $this->put(route('admin.news.update', $draft), $this->payload('submit'))->assertRedirect();
        $draft->refresh();
        $this->assertSame('pending', $draft->status);
        $this->assertNotNull($draft->submitted_at);
        $this->assertSame(999999, $draft->created_by);

        // Publishing is for approvers only, whatever the form says
        $this->post(route('admin.news.store'), $this->payload('publish', ['translations' => ['en' => ['title' => 'Sneaky publish']]]))->assertForbidden();
        $this->assertDatabaseMissing('post_translations', ['title' => 'Sneaky publish']);
        $this->post(route('admin.news.store'), $this->payload('bogus'))->assertSessionHasErrors('action');
    }

    public function test_news_waiting_for_approval_is_not_on_the_website_and_a_writer_cannot_edit_it(): void
    {
        $post = $this->writerPost('submit');
        $slug = $post->translation('en')->slug;

        $this->get('/en/news/'.$slug)->assertNotFound();
        $this->assertSame(0, Post::published()->whereKey($post->id)->count());

        $this->put(route('admin.news.update', $post), $this->payload('draft'))->assertForbidden();
        $this->get(route('admin.news.edit', $post))->assertRedirect(route('admin.news.index'));
        $this->assertSame('pending', $post->fresh()->status);

        // The writer can take it back to a draft and edit again
        $this->post(route('admin.news.withdraw', $post))->assertRedirect(route('admin.news.edit', $post));
        $this->assertSame('draft', $post->fresh()->status);
        $this->get(route('admin.news.edit', $post))->assertOk();
    }

    public function test_an_approver_sees_the_queue_approves_and_the_news_goes_live(): void
    {
        $post = $this->writerPost('submit');
        $slug = $post->translation('en')->slug;

        $this->actAs(self::APPROVER_MENUS, 888888);
        $this->get(route('admin.news.approvals.index'))->assertOk()->assertSee('ข่าวรออนุมัติ');
        $this->get(route('admin.home'))->assertOk()->assertSee(route('admin.news.approvals.index'), false);

        $this->post(route('admin.news.approvals.approve', $post))->assertRedirect(route('admin.news.approvals.index'));
        $post->refresh();
        $this->assertSame('published', $post->status);
        $this->assertSame(888888, $post->approved_by);
        $this->assertNotNull($post->approved_at);
        $this->assertNotNull($post->published_at);
        $this->get('/en/news/'.$slug)->assertOk();
    }

    public function test_the_date_the_writer_chose_is_kept_when_approved(): void
    {
        $this->actAs(self::WRITER_MENUS);
        $future = now()->addDays(3)->startOfMinute();
        $this->post(route('admin.news.store'), $this->payload('submit', ['published_at' => $future->format('Y-m-d\TH:i')]))->assertRedirect();
        $post = PostTranslation::where('locale', 'en')->where('slug', 'like', 'approval-flow-news%')->latest('id')->firstOrFail()->post;

        $this->actAs(self::APPROVER_MENUS, 888888);
        $this->post(route('admin.news.approvals.approve', $post))->assertRedirect();

        $this->assertTrue($post->fresh()->published_at->equalTo($future));
        // Scheduled: published, but not on the website until that date
        $this->get('/en/news/'.$post->translation('en')->slug)->assertNotFound();
    }

    public function test_an_approver_sends_it_back_with_a_reason_and_the_writer_sees_it(): void
    {
        $post = $this->writerPost('submit');

        $this->actAs(self::APPROVER_MENUS, 888888);
        $this->post(route('admin.news.approvals.reject', $post), ['reject_reason' => ''])->assertSessionHasErrors('reject_reason');
        $this->post(route('admin.news.approvals.reject', $post), ['reject_reason' => 'Please add a cover photo'])->assertRedirect(route('admin.news.approvals.index'));

        $post->refresh();
        $this->assertSame('draft', $post->status);
        $this->assertSame('Please add a cover photo', $post->reject_reason);
        $this->assertNull($post->submitted_at);

        $this->actAs(self::WRITER_MENUS);
        $this->get(route('admin.news.edit', $post))->assertOk()->assertSee('Please add a cover photo');

        // Sending it again clears the reason
        $this->put(route('admin.news.update', $post), $this->payload('submit'))->assertRedirect();
        $this->assertNull($post->fresh()->reject_reason);
    }

    public function test_only_approvers_reach_the_queue_and_the_approve_buttons(): void
    {
        $post = $this->writerPost('submit');

        $this->get(route('admin.news.approvals.index'))->assertForbidden();
        $this->post(route('admin.news.approvals.approve', $post))->assertForbidden();
        $this->post(route('admin.news.approvals.reject', $post), ['reject_reason' => 'x'])->assertForbidden();
        $this->assertSame('pending', $post->fresh()->status);
    }

    public function test_a_writer_changing_published_news_takes_it_off_the_website_until_it_is_approved_again(): void
    {
        $this->actAs(self::APPROVER_MENUS, 888888);
        $this->post(route('admin.news.store'), $this->payload('publish'))->assertRedirect();
        $post = PostTranslation::where('locale', 'en')->where('slug', 'like', 'approval-flow-news%')->latest('id')->firstOrFail()->post;
        $slug = $post->translation('en')->slug;
        $this->get('/en/news/'.$slug)->assertOk();

        $this->actAs(self::WRITER_MENUS);
        $this->get(route('admin.news.edit', $post))->assertOk()->assertSee(__('admin/news.edit_published_notice'));
        $this->put(route('admin.news.update', $post), $this->payload('submit', ['translations' => ['en' => ['title' => 'Approval flow news changed', 'slug' => $slug]]]))->assertRedirect();
        $this->assertSame('pending', $post->fresh()->status);
        $this->get('/en/news/'.$slug)->assertNotFound();

        $this->actAs(self::APPROVER_MENUS, 888888);
        $this->post(route('admin.news.approvals.approve', $post))->assertRedirect();
        $this->get('/en/news/'.$slug)->assertOk()->assertSee('Approval flow news changed');
    }

    public function test_an_approver_can_edit_and_publish_in_one_step_and_unpublish(): void
    {
        $post = $this->writerPost('submit');

        $this->actAs(self::APPROVER_MENUS, 888888);
        $this->get(route('admin.news.edit', $post))->assertOk()->assertSee(__('admin/news.action_approve_publish'));
        $this->put(route('admin.news.update', $post), $this->payload('publish', ['translations' => ['en' => ['slug' => $post->translation('en')->slug]]]))->assertRedirect();
        $this->assertSame('published', $post->fresh()->status);
        $this->assertSame(888888, $post->fresh()->approved_by);

        $this->put(route('admin.news.update', $post), $this->payload('draft', ['translations' => ['en' => ['slug' => $post->translation('en')->slug]]]))->assertRedirect();
        $this->assertSame('draft', $post->fresh()->status);
        $this->assertNull($post->fresh()->approved_by);
    }

    public function test_a_writer_deletes_only_drafts(): void
    {
        $draft = $this->writerPost('draft');
        $pending = $this->writerPost('submit');

        $this->delete(route('admin.news.destroy', $pending))->assertRedirect(route('admin.news.index'))->assertSessionHasErrors();
        $this->assertNull($pending->fresh()->deleted_at);

        $this->delete(route('admin.news.destroy', $draft))->assertRedirect(route('admin.news.index'));
        $this->assertSoftDeleted('posts', ['id' => $draft->id]);

        $this->actAs(self::APPROVER_MENUS, 888888);
        $this->delete(route('admin.news.destroy', $pending))->assertRedirect(route('admin.news.index'));
        $this->assertSoftDeleted('posts', ['id' => $pending->id]);
    }

    public function test_the_list_shows_every_status_and_can_filter_by_it(): void
    {
        $pending = $this->writerPost('submit');

        $this->get(route('admin.news.index', ['status' => 'pending']))->assertOk()->assertSee('ข่าวรออนุมัติ')->assertSee(__('admin/news.status_pending'));
        $this->get(route('admin.news.index', ['status' => 'published', 'q' => 'Approval flow news']))->assertOk()->assertDontSee('ข่าวรออนุมัติ');
        $this->get(route('admin.news.index', ['status' => 'bogus']))->assertSessionHasErrors('status');
        $this->assertNotNull($pending);
    }

    public function test_the_preview_shows_unpublished_news_to_the_news_and_approve_menus_only(): void
    {
        $post = $this->writerPost('draft');
        $slug = $post->translation('en')->slug;
        $this->get('/en/news/'.$slug)->assertNotFound();

        $this->get(route('admin.news.preview', $post))->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee(__('admin/news.preview_banner', ['status' => __('admin/news.status_draft')]))
            ->assertSee('ข่าวรออนุมัติ');
        $this->get(route('admin.news.preview', [$post, 'en']))->assertOk()->assertSee('Approval flow news')->assertSee(route('admin.news.preview', [$post, 'th']), false);
        // A language the post has no text in falls back to one it has
        $this->get(route('admin.news.preview', [$post, 'xx']))->assertOk()->assertSee('ข่าวรออนุมัติ');

        // An approver without the news menu can preview what waits for them, a user with neither cannot
        $this->actAs([Post::APPROVE_MENU_ID], 888888);
        $this->get(route('admin.news.preview', $post))->assertOk();
        $this->actAs([], 777777);
        $this->get(route('admin.news.preview', $post))->assertForbidden();
    }

    public function test_the_preview_of_news_without_a_date_does_not_fail_and_a_deleted_post_is_not_found(): void
    {
        $post = $this->writerPost('draft');
        $this->assertNull($post->published_at);
        $this->get(route('admin.news.preview', $post))->assertOk();
        $this->assertNull($post->fresh()->published_at, 'the preview must not save a date');

        $post->delete();
        $this->get(route('admin.news.preview', $post))->assertNotFound();
    }

    public function test_the_superuser_is_an_approver(): void
    {
        $this->setAllowedMenus(null);
        $admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $admin->_token])->actingAs($admin);

        $this->assertTrue(PermissionHelper::canApproveNews());
        $this->get(route('admin.news.approvals.index'))->assertOk();
    }
}
