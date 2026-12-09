<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminGroup;
use App\Models\AdminMenu;
use App\Models\Permission;
use App\Models\Profiles;
use App\Models\Users;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PermissionController extends Controller
{
    /**
     * The top administrator group. It has no menu rights saved: it passes every menu check through users.superuser,
     * so a user put in this group must be a superuser too.
     */
    private const SUPER_GROUP_ID = 1;

    /**
     * True when the signed-in user is a superuser. Only a superuser may put someone into the top group,
     * change or disable a superuser account, or change the top group itself; anyone else would be able to
     * raise their own rights through this menu.
     */
    private function actorIsSuperuser(): bool
    {
        return (int) Auth::user()?->superuser === 1;
    }

    /**
     * A superuser account or a member of the top group can only be changed by a superuser.
     */
    private function guardPrivilegedUser(Users $user): void
    {
        abort_if(! $this->actorIsSuperuser() && ((int) $user->superuser === 1 || (int) $user->group_id === self::SUPER_GROUP_ID), 403);
    }

    private function guardPrivilegedGroup(AdminGroup $group): void
    {
        abort_if(! $this->actorIsSuperuser() && (int) $group->id === self::SUPER_GROUP_ID, 403);
    }

    /**
     * Groups a user can be put into: the top group only for a superuser.
     *
     * @return Collection<int, AdminGroup>
     */
    private function assignableGroups()
    {
        return AdminGroup::where('active', 'y')
            ->when(! $this->actorIsSuperuser(), fn ($query) => $query->whereKeyNot(self::SUPER_GROUP_ID))
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<mixed>
     */
    private function groupRules(): array
    {
        $rules = ['required', 'integer', Rule::exists('admin_group', 'id')->where('active', 'y')];
        if (! $this->actorIsSuperuser()) {
            $rules[] = Rule::notIn([self::SUPER_GROUP_ID]);
        }

        return $rules;
    }

    /**
     * List active admin groups (admin_group).
     */
    public function adminGroup(): View
    {
        $adminGroups = AdminGroup::where('active', 'y')->orderBy('id')->get();

        return view('admin.permission.permission-group', compact('adminGroups'));
    }

    /**
     * Store a new admin group.
     */
    public function storeAdminGroup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'group_name' => ['required', 'string', 'max:255'],
        ]);

        AdminGroup::create([
            'group_name' => $validated['group_name'],
            'active' => 'y',
            'is_superuser' => false,
        ]);

        return redirect()
            ->route('admin.permission.group')
            ->with('success', __('admin/common.save'));
    }

    /**
     * Show the menu permission checkboxes for an admin group.
     * Menus already allowed (permission.active = 'y') are pre-checked.
     */
    public function editAdminGroup(AdminGroup $adminGroup): View
    {
        $adminMenus = AdminMenu::where('active', 'y')->orderBy('sort_order')->get();

        $allowedMenuIds = Permission::where('group_id', $adminGroup->id)
            ->where('active', 'y')
            ->pluck('admin_menu_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return view('admin.permission.permission-group-edit', compact('adminGroup', 'adminMenus', 'allowedMenuIds'));
    }

    /**
     * Save the menu permissions of an admin group from the checked boxes.
     */
    public function updateAdminGroupPermission(Request $request, AdminGroup $adminGroup): RedirectResponse
    {
        $this->guardPrivilegedGroup($adminGroup);
        $validated = $request->validate([
            'admin_menu_ids' => ['array'],
            'admin_menu_ids.*' => ['integer', 'exists:admin_menus,id'],
        ]);

        $checkedMenuIds = array_map('intval', $validated['admin_menu_ids'] ?? []);
        $existingPermissions = Permission::where('group_id', $adminGroup->id)->get();

        foreach ($existingPermissions as $permission) {
            $isChecked = in_array((int) $permission->admin_menu_id, $checkedMenuIds, true);

            $permission->update(['active' => $isChecked ? 'y' : 'n']);
        }
        $existingMenuIds = $existingPermissions->pluck('admin_menu_id')->map('intval')->all();

        foreach (array_diff($checkedMenuIds, $existingMenuIds) as $menuId) {
            Permission::create([
                'group_id' => $adminGroup->id,
                'admin_menu_id' => $menuId,
                'active' => 'y',
            ]);
        }

        return redirect()
            ->route('admin.permission.group')
            ->with('success', __('admin/common.save'));
    }

    public function updateAdminGroup(Request $request, AdminGroup $adminGroup): RedirectResponse
    {
        $this->guardPrivilegedGroup($adminGroup);
        $validated = $request->validate([
            'group_name' => ['required', 'string', 'max:255'],
        ]);

        $adminGroup->update(['group_name' => $validated['group_name']]);

        return redirect()
            ->route('admin.permission.group')
            ->with('success', __('admin/common.save'));
    }

    /**
     * Soft delete: set active to n instead of removing the row, so users and
     * permission rows that still point at this group keep a valid reference.
     */
    public function destroyAdminGroup(AdminGroup $adminGroup): RedirectResponse
    {
        // The top group is never removed: superusers rely on it
        abort_if((int) $adminGroup->id === self::SUPER_GROUP_ID, 403);
        $adminGroup->update(['active' => 'n']);

        return redirect()
            ->route('admin.permission.group')
            ->with('success', __('admin/common.save'));
    }

    /**
     * List admin users (users that belong to an admin group), 10 per page.
     * Filters: q = full name (first + last), group = admin_group id.
     */
    public function adminUser(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'group' => ['nullable', 'integer'],
        ]);

        $adminUsers = Users::with(['profile', 'adminGroup'])
            ->where('del_status', 0)
            ->whereNotNull('group_id')
            ->when($filters['q'] ?? null, function ($query, $keyword) {
                $like = '%'.addcslashes(trim($keyword), '%_\\').'%';

                $query->whereHas('profile', fn ($profile) => $profile->whereRaw("(firstname || ' ' || lastname) ILIKE ?", [$like]));
            })
            ->when($filters['group'] ?? null, fn ($query, $groupId) => $query->where('group_id', $groupId))
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $adminGroups = AdminGroup::where('active', 'y')->orderBy('id')->get();
        $assignableGroups = $this->assignableGroups();

        return view('admin.permission.permission-user', compact('adminUsers', 'adminGroups', 'assignableGroups'));
    }

    /**
     * Create an admin user: the account, its profile and the permission group in one transaction.
     */
    public function storeAdminUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'firstname' => ['required', 'string', 'max:255'],
            'lastname' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'group_id' => $this->groupRules(),
        ], ['group_id.not_in' => __('admin/permission.super_group_only')]);

        DB::transaction(function () use ($validated) {
            $user = new Users([
                'username' => $validated['username'],
                'email' => Str::lower($validated['email']),
                'password' => $validated['password'],
            ]);
            $user->forceFill([
                'group_id' => $validated['group_id'],
                'superuser' => (int) $validated['group_id'] === self::SUPER_GROUP_ID ? 1 : 0,
                'del_status' => 0,
            ])->save();

            Profiles::create([
                'user_id' => $user->id,
                'firstname' => $validated['firstname'],
                'lastname' => $validated['lastname'],
                'phone' => $validated['phone'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.permission.user')
            ->with('success', __('admin/common.save'));
    }

    public function editAdminUser(Users $user): View
    {
        $this->guardPrivilegedUser($user);
        $user->load('profile');

        $adminGroups = $this->assignableGroups();

        return view('admin.permission.permission-user-edit', [
            'user' => $user,
            'profile' => $user->profile,
            'adminGroups' => $adminGroups,
        ]);
    }

    /**
     * Update an admin user. The password only changes when a new one is typed.
     */
    public function updateAdminUser(Request $request, Users $user): RedirectResponse
    {
        $this->guardPrivilegedUser($user);
        // The e-mail is the sign-in name and is kept in lower case, so compare it in lower case too
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::min(12)],
            'firstname' => ['required', 'string', 'max:255'],
            'lastname' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'group_id' => $this->groupRules(),
        ], ['group_id.not_in' => __('admin/permission.super_group_only')]);

        DB::transaction(function () use ($validated, $user) {
            $user->fill(['username' => $validated['username'], 'email' => $validated['email']]);
            if (! empty($validated['password'])) {
                $user->fill(['password' => $validated['password']]);
            }

            // Into the top group: superuser. Out of it: no longer. Other users keep their flag.
            $rights = ['group_id' => $validated['group_id']];
            if ((int) $validated['group_id'] === self::SUPER_GROUP_ID) {
                $rights['superuser'] = 1;
            } elseif ((int) $user->group_id === self::SUPER_GROUP_ID) {
                $rights['superuser'] = 0;
            }

            $user->forceFill($rights)->save();

            Profiles::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'firstname' => $validated['firstname'],
                    'lastname' => $validated['lastname'],
                    'phone' => $validated['phone'] ?? null,
                ]
            );
        });

        return redirect()
            ->route('admin.permission.user')
            ->with('success', __('admin/common.save'));
    }

    /**
     * Remove admin access and disable the account: superuser = 0, group_id = null, del_status = 1.
     * Nobody can do this to their own account, that would lock them out.
     */
    public function cancelAdminUserPermission(Users $user): RedirectResponse
    {
        if ($user->is(Auth::user())) {
            return redirect()
                ->route('admin.permission.user')
                ->withErrors(['cancel' => __('admin/permission.cannot_cancel_self')]);
        }
        $this->guardPrivilegedUser($user);

        $user->forceFill([
            'superuser' => 0,
            'group_id' => null,
            'del_status' => 1,
        ])->save();

        return redirect()
            ->route('admin.permission.user')
            ->with('success', __('admin/common.save'));
    }
}
