<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\TurnstileVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, TurnstileVerifier $turnstile): RedirectResponse
    {
        $request->authenticate($turnstile);
        // Un ID de sesión nuevo al entrar evita la fijación de sesión.
        $request->session()->regenerate();

        return redirect()->intended(route('panel'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /** Cierra la sesión en todos los demás dispositivos; pide la contraseña actual. */
    public function destroyOthers(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string', 'current_password']]);

        try {
            Auth::logoutOtherDevices($request->string('password')->toString());
        } catch (\Throwable) {
            throw ValidationException::withMessages(['password' => __('auth.password')]);
        }

        return back()->with('status', __('auth.other_sessions_closed'));
    }
}
