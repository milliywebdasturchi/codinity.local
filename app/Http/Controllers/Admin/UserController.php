<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', 'exists:roles,slug'],
            'state' => ['nullable', 'in:active,blocked'],
        ]);

        $query = User::with('roles');

        if (! empty($filters['q'])) {
            $query->where(function ($query) use ($filters) {
                foreach (['name', 'username', 'email'] as $column) {
                    $query->orWhere($column, 'like', '%'.$filters['q'].'%');
                }
            });
        }
        if (! empty($filters['role'])) {
            $query->whereHas('roles', fn ($query) => $query->where('slug', $filters['role']));
        }
        if (! empty($filters['state'])) {
            $filters['state'] === 'blocked' ? $query->whereNotNull('blocked_at') : $query->whereNull('blocked_at');
        }

        return view('admin.users.index', [
            'users' => $query->latest('id')->paginate(20)->withQueryString(),
            'roles' => Role::orderBy('id')->get(),
            'filters' => $filters,
        ]);
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user->load('roles'),
            'subscription' => $user->activeSubscription(),
            'plans' => Plan::where('is_active', true)->where('slug', '!=', Plan::FREE)->orderBy('id')->get(),
            'roles' => Role::orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:161'],
            'username' => ['nullable', 'string', 'alpha_dash', 'min:3', 'max:30', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'distinct', 'exists:roles,id'],
        ]);
        $roleIds = array_map('intval', $data['role_ids'] ?? []);

        // Administrators cannot lock themselves (and possibly everyone) out.
        $adminRoleId = Role::where('slug', 'administrator')->value('id');
        if ($user->is($request->user()) && ! in_array($adminRoleId, $roleIds, true)) {
            return back()->withErrors(['role_ids' => __('ui.admin_cannot_demote_self')])->withInput();
        }

        DB::transaction(function () use ($request, $user, $data, $roleIds) {
            $user->fill(['name' => $data['name'], 'username' => $data['username'] ?? null, 'email' => $data['email']]);
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            if ($user->isDirty()) {
                $user->save();
                AuditLog::record($request->user(), 'user.update', $user);
            }

            $changes = $user->roles()->sync($roleIds);
            if ($changes['attached'] || $changes['detached']) {
                AuditLog::record($request->user(), 'user.roles', $user);
            }
        });

        return back()->with('status', __('ui.admin_saved'));
    }

    public function toggleBlock(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403);

        $user->forceFill([
            'blocked_at' => $user->blocked_at ? null : now(),
            'remember_token' => null,
        ])->save();
        if ($user->blocked_at) {
            $user->tokens()->delete();
        }
        AuditLog::record($request->user(), $user->blocked_at ? 'user.block' : 'user.unblock', $user);

        return back()->with('status', __('ui.admin_saved'));
    }
}
