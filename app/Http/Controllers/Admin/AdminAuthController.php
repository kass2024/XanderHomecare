<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Support\CustomerMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAuthController
{
    public function show(): View
    {
        return view('admin.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'email' => 'required|email:rfc|max:254',
            'password' => 'required|string|max:255',
        ]);

        if (! Auth::attempt(['email' => strtolower($input['email']), 'password' => $input['password'], 'is_admin' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'The email and password do not match an administrator account.']);
        }

        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function forgot(): View
    {
        return view('admin.forgot-password');
    }

    public function sendReset(Request $request, CustomerMailer $mailer): RedirectResponse
    {
        $email = strtolower($request->validate(['email' => 'required|email:rfc|max:254'])['email']);
        $user = User::query()->where('email', $email)->where('is_admin', true)->first();

        if ($user && CustomerMailer::enabled()) {
            Password::sendResetLink(['email' => $email], function (User $user, string $token) use ($mailer): void {
                $url = route('admin.password.reset', ['token' => $token, 'email' => $user->email]);
                $mailer->passwordReset($user, $url);
            });
        }

        return back()->with('status', 'If that email belongs to an administrator, a reset link has been sent.');
    }

    public function resetForm(Request $request, string $token): View
    {
        $email = $request->query('email');

        return view('admin.reset-password', ['token' => $token, 'email' => is_string($email) ? $email : '']);
    }

    public function reset(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email:rfc|max:254',
            'password' => ['required', 'string', 'confirmed', 'min:8', 'max:72', 'regex:/\A[\x20-\x7E]+\z/'],
        ]);
        $input['email'] = strtolower($input['email']);

        $status = Password::reset($input, function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired.']);
        }

        return redirect()->route('admin.login')->with('status', 'Password reset. You can sign in now.');
    }

    public function account(): View
    {
        return view('admin.account');
    }

    public function password(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', 'min:8', 'max:72', 'regex:/\A[\x20-\x7E]+\z/'],
        ]);

        $request->user()->update(['password' => $input['password']]);
        $request->session()->regenerate();

        return back()->with('status', 'Password updated.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
