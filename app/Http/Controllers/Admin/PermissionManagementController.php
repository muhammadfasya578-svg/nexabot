<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;

class PermissionManagementController extends Controller
{
    public function index()
    {
        $permissions = Permission::paginate(15);

        return view('admin.permissions.index', compact('permissions'));
    }

    public function store(Request $request)
    {
        $admin = Auth::guard('admin')->user();
        if (!$admin || !$admin->hasRole('Super Admin')) {
            abort(403, 'Hanya Super Admin yang dapat mengelola permission.');
        }

        $request->validate([
            'name' => 'required|string|unique:permissions,name',
        ]);

        $permission = Permission::create([
            'name' => $request->name,
            'guard_name' => 'web',
        ]);

        AuditLogger::logSystem('Buat Permission: ' . $permission->name, 'admin_rbac', [
            'permission_id' => $permission->id,
            'name' => $permission->name,
        ], $admin->id);

        return redirect()->route('admin.permissions.index')->with('success', 'Permission berhasil dibuat.');
    }

    public function destroy(Permission $permission)
    {
        $admin = Auth::guard('admin')->user();
        if (!$admin || !$admin->hasRole('Super Admin')) {
            abort(403, 'Hanya Super Admin yang dapat menghapus permission.');
        }

        $permName = $permission->name;
        $permId = $permission->id;
        $permission->delete();

        AuditLogger::logSystem('Hapus Permission: ' . $permName, 'admin_rbac', [
            'permission_id' => $permId,
            'name' => $permName,
        ], $admin->id);

        return redirect()->route('admin.permissions.index')->with('success', 'Permission berhasil dihapus.');
    }
}
