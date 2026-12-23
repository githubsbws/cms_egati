<?php

namespace App\Helpers;

use App\Models\Permission;
use App\Models\Post;
use Illuminate\Support\Facades\Auth;

/**
 * เช็คว่า user ที่ login อยู่เห็นเมนู admin รายการนั้นได้ไหม
 *
 * กฎ:
 *   1. ไม่ได้ login → false เสมอ
 *   2. superuser (users.superuser == 1) → true เสมอ เห็นทุกเมนู
 *   3. ไม่ใช่ superuser → เช็คว่า admin_menu_id นั้นถูกเปิดสิทธิ์ให้
 *      group_id ของ user ไว้หรือไม่ (ตาราง permission, active = 1)
 *
 * ใช้ผ่าน Blade directive @canmenu($menuId) ... @endcanmenu
 * หรือเรียกตรงด้วย PermissionHelper::canMenu($menuId)
 */
class PermissionHelper
{
    /**
     * cache รายการ admin_menu_id ที่ user คนปัจจุบันมีสิทธิ์เห็น
     * (query ครั้งเดียวต่อ request แม้เรียกเช็คหลายเมนูในหน้าเดียว)
     *
     * @var array<int, int>|null
     */
    protected static ?array $allowedMenuIds = null;

    public static function canMenu(int|string $menuId): bool
    {
        if (! Auth::check()) {
            return false;
        }

        $user = Auth::user();

        if ((int) $user->superuser === 1) {
            return true;
        }

        return in_array((int) $menuId, self::allowedMenuIds($user->group_id), true);
    }

    /**
     * Can the user approve and publish news? Groups with the "approve news" menu, and superusers.
     */
    public static function canApproveNews(): bool
    {
        return self::canMenu(Post::APPROVE_MENU_ID);
    }

    /**
     * Can the user open one sub menu of a main menu? True with the permission of the main menu, or when the sub menu
     * is marked 'always' in config/admin_menu.php and the user belongs to a group (an account with no group gets nothing).
     */
    public static function canMenuChild(int|string $menuId, string $childKey): bool
    {
        if (self::canMenu($menuId)) {
            return true;
        }

        return self::isOpenChild($menuId, $childKey) && self::isGroupMember();
    }

    /**
     * Sub menus (config entries) of a main menu that the user can see: all of them with the permission of the
     * main menu, otherwise only those marked 'always'. Empty for a user outside any group.
     *
     * @param  array<int, array<string, mixed>>  $children
     * @return array<int, array<string, mixed>>
     */
    public static function visibleChildren(int|string $menuId, array $children): array
    {
        if (self::canMenu($menuId)) {
            return $children;
        }

        if (! self::isGroupMember()) {
            return [];
        }

        return array_values(array_filter($children, fn (array $child): bool => ! empty($child['always'])));
    }

    /**
     * Names (with their codes) of the sub menus of a main menu that every group member can open without the permission
     * of the main menu, for the note in the group permission form. Empty when the menu has none.
     *
     * @return array<int, string>
     */
    public static function openChildLabels(int|string $menuId): array
    {
        $menu = collect(config('admin_menu'))->firstWhere('id', (int) $menuId);

        return collect($menu['children'] ?? [])
            ->filter(fn (array $child): bool => ! empty($child['always']))
            ->map(fn (array $child): string => trim(($child['code'] ?? '').' '.MenuLabel::for($child['key'])))
            ->values()
            ->all();
    }

    protected static function isGroupMember(): bool
    {
        return Auth::check() && Auth::user()->group_id !== null;
    }

    protected static function isOpenChild(int|string $menuId, string $childKey): bool
    {
        $menu = collect(config('admin_menu'))->firstWhere('id', (int) $menuId);

        return collect($menu['children'] ?? [])->contains(fn (array $child): bool => ($child['key'] ?? null) === $childKey && ! empty($child['always']));
    }

    /**
     * ดึงรายการ admin_menu_id ที่ group_id นี้มีสิทธิ์เห็น (cache ไว้ใน request เดียว)
     *
     * @return array<int, int>
     */
    protected static function allowedMenuIds(?int $groupId): array
    {
        if (is_null($groupId)) {
            return [];
        }

        if (is_null(self::$allowedMenuIds)) {
            self::$allowedMenuIds = Permission::where('group_id', $groupId)
                ->where('active', 'y')
                ->pluck('admin_menu_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return self::$allowedMenuIds;
    }
}
