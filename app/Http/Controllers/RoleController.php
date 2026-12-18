<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Display all pharmacy roles.
     */
    public function index()
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->withCount('permissions')
            ->withCount('users')
            ->orderByRaw("CASE WHEN name = 'Administrator' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate(15);

        $totalRoles = Role::where('guard_name', 'web')->count();

        $totalPermissions = Permission::where('guard_name', 'web')->count();

        $assignedUsers = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.guard_name', 'web')
            ->distinct()
            ->count('model_has_roles.model_id');

        return view('roles.index', compact(
            'roles',
            'totalRoles',
            'totalPermissions',
            'assignedUsers'
        ));
    }

    /**
     * Show the role creation form.
     */
    public function create()
    {
        $permissions = $this->getGroupedPermissions();

        return view('roles.create', compact('permissions'));
    }

    /**
     * Store a new pharmacy role.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9 _-]+$/',
                Rule::unique('roles', 'name')->where('guard_name', 'web'),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [
                'integer',
                'distinct',
                Rule::exists('permissions', 'id')->where('guard_name', 'web'),
            ],
        ]);

        DB::transaction(function () use ($validated) {
            $role = Role::create([
                'name' => $validated['name'],
                'guard_name' => 'web',
            ]);

            $permissionIds = $validated['permissions'] ?? [];

            $permissions = Permission::where('guard_name', 'web')
                ->whereIn('id', $permissionIds)
                ->get();

            $role->syncPermissions($permissions);
        });

        return redirect()
            ->route('roles.index')
            ->with('success', 'Pharmacy role created successfully.');
    }

    /**
     * Show the role editing form.
     */
    public function edit(Role $role)
    {
        abort_unless($role->guard_name === 'web', 404);

        $permissions = $this->getGroupedPermissions();

        $assignedPermissions = $role->permissions()
            ->pluck('permissions.id')
            ->map(fn ($id) => (int) $id)
            ->toArray();

        return view('roles.edit', compact(
            'role',
            'permissions',
            'assignedPermissions'
        ));
    }

    /**
     * Update a pharmacy role and its permissions.
     */
    public function update(Request $request, Role $role)
    {
        abort_unless($role->guard_name === 'web', 404);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9 _-]+$/',
                Rule::unique('roles', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($role->id),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [
                'integer',
                'distinct',
                Rule::exists('permissions', 'id')->where('guard_name', 'web'),
            ],
        ]);

        if ($role->name === 'Administrator') {
            if ($validated['name'] !== 'Administrator') {
                throw ValidationException::withMessages([
                    'name' => 'The Administrator role name cannot be changed.',
                ]);
            }

            $submittedPermissions = $validated['permissions'] ?? [];

            $allPermissionIds = Permission::where('guard_name', 'web')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->toArray();

            $submittedPermissions = array_map('intval', $submittedPermissions);
            sort($submittedPermissions);

            if ($submittedPermissions !== $allPermissionIds) {
                throw ValidationException::withMessages([
                    'permissions' => 'The Administrator role must retain all system permissions.',
                ]);
            }
        }

        DB::transaction(function () use ($validated, $role) {
            $role->update([
                'name' => $validated['name'],
            ]);

            $permissionIds = $validated['permissions'] ?? [];

            $permissions = Permission::where('guard_name', 'web')
                ->whereIn('id', $permissionIds)
                ->get();

            $role->syncPermissions($permissions);
        });

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role and permissions updated successfully.');
    }

    /**
     * Delete a pharmacy role.
     */
    public function destroy(Role $role)
    {
        abort_unless($role->guard_name === 'web', 404);

        if ($role->name === 'Administrator') {
            return back()->with(
                'error',
                'The Administrator role cannot be deleted.'
            );
        }

        if ($role->users()->exists()) {
            return back()->with(
                'error',
                'This role cannot be deleted because it is assigned to staff members.'
            );
        }

        $role->delete();

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role deleted successfully.');
    }

    /**
     * Group permissions for the role forms.
     */
    private function getGroupedPermissions()
    {
        $permissions = Permission::where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        return $permissions->groupBy(function ($permission) {
            $prefix = explode('.', $permission->name)[0];

            return match ($prefix) {
                'dashboard' => 'Dashboard',
                'users' => 'User Management',
                'roles' => 'Roles & Permissions',
                'medicines' => 'Medicines',
                'inventory' => 'Inventory',
                'suppliers' => 'Suppliers',
                'purchases' => 'Purchases',
                'sales' => 'Sales',
                'payments' => 'Payments',
                'prescriptions' => 'Prescriptions',
                'customers' => 'Customers',
                'expenses' => 'Expenses',
                'reports' => 'Reports',
                'settings' => 'Settings',
                default => ucfirst($prefix),
            };
        });
    }
}
