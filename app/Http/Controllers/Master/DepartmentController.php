<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\DepartmentRequest;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        return view('master.departments.index', [
            'records' => Department::query()->withCount('users')->orderBy('department')->get(),
        ]);
    }

    public function store(DepartmentRequest $request): RedirectResponse
    {
        Department::create($request->modelData());

        return $this->done('Departemen berhasil ditambahkan.');
    }

    public function update(DepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update($request->modelData());

        return $this->done('Departemen berhasil diperbarui.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        if ($department->users()->exists()) {
            return redirect()->route('master.departments.index')
                ->with('error', 'Departemen tidak dapat dihapus karena masih dipakai user.');
        }

        $department->delete();

        return $this->done('Departemen berhasil dihapus.');
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('master.departments.index')->with('success', $message);
    }
}
