<?php

namespace App\Helpers;

use Illuminate\Support\Str;

/**
 * Menu codes of the back office (M01 for a main menu, M01-02 for its second sub menu), set in config/admin_menu.php.
 * A code stays with its menu when menus are reordered, so manuals and support requests can quote it.
 */
class MenuCode
{
    /**
     * Code of a main menu (admin_menus.id), or null (the home page has none).
     */
    public static function forMenu(int|string $menuId): ?string
    {
        foreach (config('admin_menu') as $menu) {
            if ((int) $menu['id'] === (int) $menuId) {
                return $menu['code'] ?? null;
            }
        }

        return null;
    }

    /**
     * Code of the menu the current page belongs to: the sub menu when it has one, else the main menu.
     */
    public static function current(): ?string
    {
        foreach (config('admin_menu') as $menu) {
            foreach ($menu['children'] ?? [] as $child) {
                if (! empty($child['route']) && request()->routeIs(...($child['active'] ?? [$child['route']]))) {
                    return $child['code'] ?? null;
                }
            }

            $route = $menu['route'] ?? null;
            if (empty($menu['children']) && is_string($route) && $route !== 'null' && ! str_starts_with($route, '/')
                && request()->routeIs(Str::beforeLast($route, '.').'.*')) {
                return $menu['code'] ?? null;
            }
        }

        return null;
    }
}
