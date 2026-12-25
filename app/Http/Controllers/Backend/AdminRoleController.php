<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\AdminRole;
use App\Services\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Roles & Permissions of the admin panel (Super Admin only, see AdminPermission). */
class AdminRoleController extends Controller
{
    public function index()
    {
        return view('backend.roles.index', [
            'roles' => AdminRole::withCount('admins')->orderBy('name')->get(),
            'sections' => config('admin_permissions.sections'),
        ]);
    }

    public function create()
    {
        return $this->form(new AdminRole(['permissions' => []]));
    }

    public function edit($id)
    {
        return $this->form(AdminRole::withCount('admins')->findOrFail($id));
    }

    public function store(Request $request)
    {
        $role = AdminRole::create($this->validated($request));

        return redirect()->route('admin-roles.index')->with('success', 'Role ' . $role->name . ' added.');
    }

    public function update(Request $request, $id)
    {
        $role = AdminRole::findOrFail($id);
        $role->update($this->validated($request, $role->id));

        return redirect()->route('admin-roles.index')->with('success', 'Role ' . $role->name . ' saved.');
    }

    public function destroy($id)
    {
        $role = AdminRole::withCount('admins')->findOrFail($id);
        if ($role->admins_count) {
            return redirect()->route('admin-roles.index')
                ->with('error', 'Users still have this role. Give them another role first.');
        }
        $role->delete();

        return redirect()->route('admin-roles.index')->with('success', 'Role deleted.');
    }

    private function form(AdminRole $role)
    {
        return view('backend.roles.form', [
            'role' => $role,
            'groups' => collect(config('admin_permissions.sections'))
                // Sections that depend on another one come after it
                ->sortBy(fn ($section) => isset($section['needs']) ? 1 : 0)->groupBy('group', true),
            'available' => AdminAccess::sectionLevels(),
            'levels' => config('admin_permissions.levels'),
        ]);
    }

    private function validated(Request $request, $id = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('admin_roles', 'name')->ignore($id),
                Rule::notIn(['Super Admin', 'super admin', 'superadmin', 'Superadmin'])],
            'description' => 'nullable|string|max:190',
            'permissions' => 'required|array',
            'permissions.*' => 'string',
        ], [
            'name.unique' => 'There is already a role with this name.',
            'name.not_in' => 'Super Admin is built in. Choose another name.',
            'permissions.required' => 'Tick at least one permission.',
        ]);
        $data['permissions'] = AdminAccess::clean($data['permissions']);
        if (!$data['permissions']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['permissions' => 'Tick at least one permission.']);
        }

        return $data;
    }
}
