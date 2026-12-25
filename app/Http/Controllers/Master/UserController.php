<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\UserRequest;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('master.users.index', [
            'records' => User::query()->with(['role', 'department'])->orderBy('name')->get(),
            'roles' => Role::query()->orderBy('id_role')->get(),
            'departments' => Department::query()->orderBy('department')->get(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        User::create($request->validated());

        return $this->done('Akun user berhasil ditambahkan.');
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        // Admin tidak boleh mengubah role akunnya sendiri (mencegah kehilangan akses admin).
        if ($user->is($request->user()) && (int) $data['role_id'] !== (int) $user->role_id) {
            return $this->fail('Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        // Password kosong = tidak diubah.
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return $this->done('Akun user berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return $this->fail('Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->tickets()->exists() || $user->ticketComments()->exists()) {
            return $this->fail('Akun tidak dapat dihapus karena sudah memiliki riwayat tiket/komentar.');
        }

        $user->delete();

        return $this->done('Akun user berhasil dihapus.');
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('master.users.index')->with('success', $message);
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('master.users.index')->with('error', $message);
    }
}
