<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login', [
            'demoEnabled' => config('helpdesk.demo_login.enabled'),
            'demoRoles' => array_keys(config('helpdesk.demo_login.accounts')),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /** Demo login satu klik (FR-02): hanya aktif jika config helpdesk.demo_login.enabled. */
    public function demo(Request $request, string $role): RedirectResponse
    {
        abort_unless(config('helpdesk.demo_login.enabled'), 404);

        $email = config("helpdesk.demo_login.accounts.{$role}");
        abort_if($email === null, 404);

        Auth::login(User::query()->where('email', $email)->firstOrFail());
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
