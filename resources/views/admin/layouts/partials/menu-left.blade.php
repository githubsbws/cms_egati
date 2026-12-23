{{-- resources/views/layouts/partials/menu-left.blade.php --}}
@php
    $menuConfig = collect(config('admin_menu'))->keyBy('id');

    $adminMenus = \App\Models\AdminMenu::active()->orderBy('sort_order')->get()->map(function ($menu) use ($menuConfig) {
        $meta = $menuConfig->get($menu->id);

        $menu->icon = $meta['icon'] ?? 'bi-dot';
        $menu->code = $meta['code'] ?? null;
        $menu->route_name = $meta['route'] ?? null;
        $menu->children = $meta['children'] ?? [];

        return $menu;
    });
@endphp
<aside class="app-sidebar bg-dark-subtle shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="{{ route('admin.home') }}" class="brand-link">
            <span class="brand-text fw-light">Egati Admin</span> {{-- {{ config('app.name') }} --}}
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu">
                @foreach ($adminMenus as $menu)
                    @php
                        // With the permission of the menu: every sub menu. Without it: only the sub menus open to every group member
                        $children = \App\Helpers\PermissionHelper::visibleChildren($menu->id, $menu->children);
                        $hasChildren = count($children) > 0;
                        $showMenu = $hasChildren || \App\Helpers\PermissionHelper::canMenu($menu->id);
                        $isOpen = $hasChildren && collect($children)->contains(
                            fn ($child) => ! empty($child['route']) && request()->routeIs(...($child['active'] ?? [$child['route']]))
                        );
                        // Top-level item with a named route stays highlighted on its sub pages (admin.news.* for admin.news.index)
                        $isCurrent = ! $hasChildren && $menu->route_name && ! str_starts_with($menu->route_name, '/')
                            && request()->routeIs(\Illuminate\Support\Str::beforeLast($menu->route_name, '.').'.*');
                    @endphp

                    @if ($showMenu)
                    <li class="nav-item {{ $isOpen ? 'menu-open' : '' }}">
                        <a href="{{ ! $hasChildren && $menu->route_name ? (str_starts_with($menu->route_name, '/') ? url($menu->route_name) : route($menu->route_name)) : '#' }}"
                           class="nav-link {{ $isOpen || $isCurrent ? 'active' : '' }}">
                            <i class="nav-icon bi {{ $menu->icon }}"></i>
                            <p>
                                @if ($menu->code)<span class="badge text-bg-warning font-monospace me-1">{{ $menu->code }}</span>@endif{{ $menu->label }}
                                @if ($menu->id === \App\Models\Post::APPROVE_MENU_ID && ($waiting = \App\Models\Post::where('status', 'pending')->count()) > 0)
                                    <span class="badge text-bg-danger rounded-pill ms-1" title="{{ __('admin/news.waiting_count', ['n' => $waiting]) }}">{{ $waiting }}</span>
                                @endif
                                @if ($hasChildren)
                                    <i class="nav-arrow bi bi-chevron-right"></i>
                                @endif
                            </p>
                        </a>

                        @if ($hasChildren)
                            <ul class="nav nav-treeview">
                                @foreach ($children as $child)
                                    <li class="nav-item">
                                        <a href="{{ ! empty($child['route']) ? route($child['route']) : '#' }}"
                                           class="nav-link {{ ! empty($child['route']) && request()->routeIs(...($child['active'] ?? [$child['route']])) ? 'active' : '' }}">
                                            {{-- <i class="nav-icon bi bi-circle"></i> --}}
                                            <p>@if (! empty($child['code']))<span class="badge text-bg-info font-monospace me-1">{{ $child['code'] }}</span>@endif{{ \App\Helpers\MenuLabel::for($child['key']) }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                    @endif
                @endforeach
            </ul>
        </nav>
    </div>
</aside>