<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\RoleRequest;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('master.roles.index', [
            'records' => Role::query()->withCount('users')->orderBy('id_role')->get(),
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        Role::create($request->modelData());

        return $this->done('Role berhasil ditambahkan.');
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        if ($role->isProtected()) {
            return $this->fail("Role {$role->role} adalah role inti sistem dan tidak dapat diubah.");
        }

        $role->update($request->modelData());

        return $this->done('Role berhasil diperbarui.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->isProtected()) {
            return $this->fail("Role {$role->role} adalah role inti sistem dan tidak dapat dihapus.");
        }

        if ($role->users()->exists()) {
            return $this->fail('Role tidak dapat dihapus karena masih dipakai user.');
        }

        $role->delete();

        return $this->done('Role berhasil dihapus.');
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('master.roles.index')->with('success', $message);
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('master.roles.index')->with('error', $message);
    }
}
