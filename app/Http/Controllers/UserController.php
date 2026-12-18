<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display all staff accounts.
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));

        $users = User::query()
            ->with('roles')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('is_active', $request->status === 'active');
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $totalUsers = User::count();
        $activeUsers = User::where('is_active', true)->count();
        $inactiveUsers = User::where('is_active', false)->count();

        return view('users.index', compact(
            'users',
            'search',
            'totalUsers',
            'activeUsers',
            'inactiveUsers'
        ));
    }

    /**
     * Show the staff registration form.
     */
    public function create()
    {
        $roles = Role::where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        return view('users.create', compact('roles'));
    }

    /**
     * Save a new staff account.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'string',
                'min:10',
                'confirmed',
            ],
            'role' => [
                'required',
                Rule::exists('roles', 'name')
                    ->where('guard_name', 'web'),
            ],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'is_active' => true,
            ]);

            $user->assignRole($validated['role']);
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'Staff account created successfully.');
    }

    /**
     * Show the staff editing form.
     */
    public function edit(User $user)
    {
        $roles = Role::where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        $currentRole = $user->roles()
            ->where('guard_name', 'web')
            ->value('name');

        return view('users.edit', compact(
            'user',
            'roles',
            'currentRole'
        ));
    }

    /**
     * Update staff details and role.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email,' . $user->id,
            ],
            'role' => [
                'required',
                Rule::exists('roles', 'name')
                    ->where('guard_name', 'web'),
            ],
        ]);

        $isRemovingAdministrator = $user->hasRole('Administrator')
            && $validated['role'] !== 'Administrator';

        if (
            $isRemovingAdministrator
            && $user->is_active
            && $this->isLastActiveAdministrator($user)
        ) {
            throw ValidationException::withMessages([
                'role' => 'You cannot remove the Administrator role from the last active administrator.',
            ]);
        }

        DB::transaction(function () use ($validated, $user) {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);

            $user->syncRoles([$validated['role']]);
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'Staff account updated successfully.');
    }

    /**
     * Activate or deactivate a staff account.
     */
    public function toggleStatus(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with(
                'error',
                'You cannot deactivate your own account.'
            );
        }

        if (
            $user->is_active
            && $user->hasRole('Administrator')
            && $this->isLastActiveAdministrator($user)
        ) {
            return back()->with(
                'error',
                'You cannot deactivate the last active administrator.'
            );
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        return back()->with(
            'success',
            $user->is_active
                ? 'Staff account activated successfully.'
                : 'Staff account deactivated successfully.'
        );
    }

    /**
     * Reset a staff member's password.
     */
    public function resetPassword(Request $request, User $user)
    {
        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                'min:10',
                'confirmed',
            ],
        ]);

        $user->update([
            'password' => $validated['password'],
        ]);

        return back()->with(
            'success',
            'Staff password reset successfully.'
        );
    }

    /**
     * Determine whether the supplied user is the last active administrator.
     */
    private function isLastActiveAdministrator(User $user): bool
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('roles', function ($query) {
                $query->where('name', 'Administrator')
                    ->where('guard_name', 'web');
            })
            ->count() <= 1;
    }
}
