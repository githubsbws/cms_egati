<?php

namespace App\Http\Middleware;

use App\Helpers\PermissionHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Block a route unless the signed-in user can see the given admin menu.
 * Usage: ->middleware('menu.permission:10') where 10 is admin_menus.id.
 * With a second value, ->middleware('menu.permission:7,procurement_winner_out'), a sub menu marked 'always' in
 * config/admin_menu.php is also open to every group member (see PermissionHelper::canMenuChild).
 * Hiding a link with @canmenu is not enough, the URL itself must be checked too.
 */
class EnsureMenuPermission
{
    public function handle(Request $request, Closure $next, string $menuId, ?string $childKey = null): Response
    {
        $allowed = $childKey === null ? PermissionHelper::canMenu($menuId) : PermissionHelper::canMenuChild($menuId, $childKey);
        abort_unless($allowed, 403);

        return $next($request);
    }
}
