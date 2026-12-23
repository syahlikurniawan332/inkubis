<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Socialite\Socialite;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return $this->getRedirectRoute(Auth::user());
    }

    public function google_redirect()
    {
        abort_unless(config('services.google.enabled'), 404);

        return Socialite::driver('google')->redirect();
    }

    public function google_callback()
    {
        abort_unless(config('services.google.enabled'), 404);

        if (request()->has('error') || ! request()->has('code')) {
            return redirect()->route('login')
                ->with('error', 'Login dibatalkan atau terjadi kesalahan.');
        }

        $googleUser = Socialite::driver('google')->user();
        $user = User::whereEmail($googleUser->getEmail())->first();
        if (! $user) {
            $user = User::create([
                'name' => $googleUser->name,
                'email' => $googleUser->email,
                'password' => bcrypt(str()->random(24)),
            ]);
        }
        Auth::login($user);

        request()->session()->regenerate();

        return $this->getRedirectRoute($user);
    }

    private function getRedirectRoute(User $user): RedirectResponse
    {
        $roleRoutes = [
            'super_admin' => 'admin.dashboard',
            'tenant' => 'tenant.dashboard',
        ];

        $routeName = $roleRoutes[$user->role] ?? 'welcome';

        return redirect()->route($routeName);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
