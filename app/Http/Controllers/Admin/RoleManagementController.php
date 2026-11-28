<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleManagementController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->paginate(10);
        $permissions = Permission::all();

        return view('admin.roles.index', compact('roles', 'permissions'));
    }

    public function store(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        if (!$admin || !$admin->hasRole('Super Admin')) {
            abort(403, 'Hanya Super Admin yang dapat membuat role.');
        }

        $request->validate([
            'name' => 'required|string|unique:roles,name',
            'permissions' => 'nullable|array',
        ]);

        $requestedPermissions = $request->input('permissions', []);
        $role = Role::create([
            'name' => $request->name,
            'guard_name' => 'web',
        ]);

        if (!empty($requestedPermissions)) {
            $role->syncPermissions($requestedPermissions);
        }

        AuditLogger::logSystem('Buat Role: ' . $role->name, 'admin_rbac', [
            'role_id' => $role->id,
            'name' => $role->name,
            'permissions' => $requestedPermissions,
        ], $admin->id);

        return redirect()->route('admin.roles.index')->with('success', 'Role berhasil dibuat.');
    }

    public function update(Request $request, Role $role)
    {
        $admin = Auth::guard('admin')->user();
        if (!$admin) {
            abort(403);
        }

        if ($role->name === 'Super Admin' && !$admin->hasRole('Super Admin')) {
            abort(403, 'Admin non-Super Admin tidak boleh mengedit role Super Admin.');
        }

        if ($admin->roles->contains('id', $role->id) && !$admin->hasRole('Super Admin')) {
            abort(403, 'Admin tidak boleh mengedit role miliknya sendiri.');
        }

        if (!$admin->hasRole('Super Admin')) {
            abort(403, 'Hanya Super Admin yang dapat mengubah role.');
        }

        $request->validate([
            'name' => 'required|string|unique:roles,name,' . $role->id,
            'permissions' => 'nullable|array',
        ]);

        $requestedPermissions = $request->input('permissions', []);
        if (!$admin->hasRole('Super Admin')) {
            $owned = $admin->getAllPermissions()->pluck('name')->all();
            $disallowed = array_diff($requestedPermissions, $owned);
            if (!empty($disallowed)) {
                abort(403, 'Tidak boleh memberikan permission yang tidak Anda miliki.');
            }
        }

        $oldName = $role->name;
        $oldPermissions = $role->permissions->pluck('name')->all();

        $role->update([
            'name' => $request->name,
        ]);

        $role->syncPermissions($requestedPermissions);

        AuditLogger::logSystem('Update Role: ' . $role->name, 'admin_rbac', [
            'role_id' => $role->id,
            'old' => ['name' => $oldName, 'permissions' => $oldPermissions],
            'new' => ['name' => $role->name, 'permissions' => $requestedPermissions],
        ], $admin->id);

        return redirect()->route('admin.roles.index')->with('success', 'Role berhasil diperbarui.');
    }

    public function destroy(Role $role)
    {
        $admin = Auth::guard('admin')->user();
        if (!$admin || !$admin->hasRole('Super Admin')) {
            abort(403, 'Hanya Super Admin yang dapat menghapus role.');
        }

        if ($role->name === 'Super Admin') {
            return redirect()->route('admin.roles.index')->with('error', 'Role Super Admin tidak dapat dihapus.');
        }

        $roleName = $role->name;
        $roleId = $role->id;
        $role->delete();

        AuditLogger::logSystem('Hapus Role: ' . $roleName, 'admin_rbac', [
            'role_id' => $roleId,
            'name' => $roleName,
        ], $admin->id);

        return redirect()->route('admin.roles.index')->with('success', 'Role berhasil dihapus.');
    }
}
