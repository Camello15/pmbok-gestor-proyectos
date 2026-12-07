<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']], [], ['email' => 'correo electrónico']);

        Password::sendResetLink(['email' => mb_strtolower((string) $request->input('email'))]);

        // Mismo mensaje exista o no la cuenta, para no revelar qué correos están registrados.
        return back()->with('status', 'Si el correo está registrado, recibirá un enlace para restablecer la contraseña.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [], ['email' => 'correo electrónico', 'password' => 'contraseña']);

        $status = Password::reset(
            [
                'email' => mb_strtolower((string) $request->input('email')),
                'password' => (string) $request->input('password'),
                'password_confirmation' => (string) $request->input('password_confirmation'),
                'token' => (string) $request->input('token'),
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Contraseña restablecida. Ya puede iniciar sesión.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'El enlace no es válido o ha caducado. Solicite uno nuevo.']);
    }
}
