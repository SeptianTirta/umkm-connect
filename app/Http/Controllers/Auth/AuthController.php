<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Display the login page.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate a user session.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Email atau kata sandi tidak valid.',
                ]);
        }

        $request->session()->regenerate();

        return $this->redirectByRole($request->user())
            ->with('success', 'Selamat datang kembali, ' . $request->user()->name . '!');
    }

    /**
     * Display the registration page.
     */
    public function showRegisterForm(): View
    {
        return view('auth.register');
    }

    /**
     * Register a new non-admin user and start an authenticated session.
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectByRole($user)
            ->with('success', 'Pendaftaran akun berhasil! Selamat bergabung di UMKM CONNECT.');
    }

    /**
     * Log the user out and invalidate the current session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('home')
            ->with('success', 'Anda telah keluar dari akun.');
    }

    /**
     * Determine post-authentication destination by user role and business status.
     */
    private function redirectByRole(User $user): RedirectResponse
    {
        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if (in_array($user->role, ['umkm_owner', 'creative_partner'], true)) {
            $business = $user->currentBusiness();

            if ($business && $business->verification_status === 'approved') {
                return redirect()->route('dashboard');
            }

            return redirect()->route('dashboard.business.edit');
        }

        return redirect()->route('home');
    }
}
