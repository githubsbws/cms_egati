<?php

namespace Tests\Feature\Admin;

use App\Helpers\MenuCode;
use App\Models\AdminGroup;
use App\Models\Post;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Menu codes of the back office: M01 for a main menu, M01-02 for a sub menu (config/admin_menu.php).
 */
class AdminMenuCodeTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $admin->_token])->actingAs($admin);
    }

    public function test_every_menu_has_a_unique_code_in_the_agreed_format(): void
    {
        $codes = [];
        foreach (config('admin_menu') as $menu) {
            if ($menu['id'] !== 1) { // the home page has no code
                $this->assertMatchesRegularExpression('/^M\d{2}$/', $menu['code'] ?? '', "menu {$menu['id']} needs a code");
                $codes[] = $menu['code'];
            }
            foreach ($menu['children'] ?? [] as $child) {
                $this->assertMatchesRegularExpression('/^'.$menu['code'].'-\d{2}$/', $child['code'] ?? '', "sub menu {$child['key']} needs a code under {$menu['code']}");
                $codes[] = $child['code'];
            }
        }

        $this->assertSame($codes, array_unique($codes), 'Menu codes must be unique.');
        $this->assertNull(MenuCode::forMenu(1));
        $this->assertSame('M07', MenuCode::forMenu(7));
    }

    public function test_the_sidebar_and_the_page_header_show_the_code_of_the_menu(): void
    {
        $this->get(route('admin.procurement.price.index'))->assertOk()
            ->assertSee('<span class="badge text-bg-warning font-monospace me-1">M07</span>', false)
            ->assertSee('<span class="badge text-bg-info font-monospace me-1">M07-02</span>', false)
            ->assertSee('<span class="badge text-bg-primary font-monospace fs-6 me-2 align-middle">M07-02</span>', false);

        $this->get(route('admin.business.index'))->assertOk()->assertSee('align-middle">M03</span>', false);
        $this->get(route('admin.settings.seo.edit'))->assertOk()->assertSee('align-middle">M01-04</span>', false);
        $this->get(route('admin.news.edit', Post::firstOrFail()))->assertOk()->assertSee('align-middle">M08-01</span>', false);
    }

    public function test_the_page_header_is_compiled_with_and_without_a_code(): void
    {
        // a directive stuck to the end of another one (@endif@yield) is printed as text instead of being compiled
        foreach ([route('admin.home'), route('admin.procurement.price.index'), route('admin.business.index')] as $url) {
            $this->get($url)->assertOk()->assertDontSee('@yield', false)->assertDontSee('@endif', false)->assertDontSee('@if', false);
        }
    }

    public function test_the_home_page_shows_no_code_in_its_header(): void
    {
        $this->get(route('admin.home'))->assertOk()->assertDontSee('badge text-bg-primary font-monospace fs-6', false);
    }

    public function test_the_group_permission_page_shows_the_codes(): void
    {
        $group = AdminGroup::create(['group_name' => 'Code group', 'active' => 'y', 'is_superuser' => 0]);

        $this->get(route('admin.permission.group.edit', $group))->assertOk()->assertSee('badge text-bg-primary font-monospace me-1">M07</span>', false);
    }
}
