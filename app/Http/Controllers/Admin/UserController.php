<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    private const ADMIN_ROLES = ['super_admin', 'admin_operator'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $term = trim((string) $request->input('q'));
        $role = (string) $request->input('role');
        $status = (string) $request->input('status');

        $users = User::with('role')
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")))
            ->when($role !== '', fn ($q) => $q->whereHas('role', fn ($r) => $r->where('name', $role)))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::orderBy('id')->get(),
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user->load('role'),
            'roles' => $this->assignableRoles($request->user()),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        $data = $request->validate([
            'role_id' => ['required', Rule::exists('roles', 'id')],
        ]);

        $newRole = Role::findOrFail($data['role_id']);
        $currentRole = $user->role;
        $isActive = $request->boolean('is_active');

        $touchesAdmin = in_array($currentRole->name, self::ADMIN_ROLES, true)
            || in_array($newRole->name, self::ADMIN_ROLES, true);

        if ($touchesAdmin && ! $actor->hasPermission('admins.manage')) {
            abort(403, 'Anda tidak memiliki izin untuk mengelola administrator.');
        }

        if ($user->is($actor) && ($newRole->id !== $user->role_id || ! $isActive)) {
            throw ValidationException::withMessages([
                'is_active' => 'Anda tidak dapat mengubah peran atau menonaktifkan akun Anda sendiri.',
            ]);
        }

        $removesSuperAdmin = $currentRole->name === 'super_admin'
            && ($newRole->name !== 'super_admin' || ! $isActive);

        if ($removesSuperAdmin && $this->activeSuperAdminCount() <= 1) {
            throw ValidationException::withMessages([
                'is_active' => 'Harus tersisa minimal satu Super Admin yang aktif.',
            ]);
        }

        $old = ['role' => $currentRole->name, 'is_active' => $user->is_active];

        $user->update(['role_id' => $newRole->id, 'is_active' => $isActive]);

        $this->audit->record('user.update', $user, $old, [
            'role' => $newRole->name,
            'is_active' => $isActive,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Data {$user->name} berhasil diperbarui.");
    }

    /**
     * @return Collection<int, Role>
     */
    private function assignableRoles(User $actor): Collection
    {
        return Role::query()
            ->when(! $actor->hasPermission('admins.manage'), fn ($q) => $q->whereNotIn('name', self::ADMIN_ROLES))
            ->orderBy('id')
            ->get();
    }

    private function activeSuperAdminCount(): int
    {
        return User::where('is_active', true)
            ->whereHas('role', fn ($q) => $q->where('name', 'super_admin'))
            ->count();
    }
}
