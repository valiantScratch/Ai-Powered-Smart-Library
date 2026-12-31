<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\MembershipTier;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Hand-rolled authentication (rather than Breeze/Jetstream) so every step
 * of login/registration is visible and explainable in this one file, per
 * the project's "explain each part" requirement.
 */
class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $identifier = trim($credentials['email']);
        $loginField = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'student_id';

        // Throttle login attempts per email+IP to slow down brute-force
        // guessing - a lightweight version of what Laravel's Breeze
        // scaffolding does out of the box.
        $throttleKey = Str::lower($identifier).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        if (! Auth::attempt([
            $loginField => $identifier,
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey);

            return back()->withErrors([
                'email' => 'These credentials do not match our records.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);
        $user = Auth::user();

        if (! $user || ! $user->isApproved()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Your account is waiting for admin approval.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request, MembershipService $memberships): RedirectResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data, $memberships): User {
            $basicTier = MembershipTier::firstOrCreate(
                ['name' => 'Basic'],
                ['max_books' => 2, 'loan_period_days' => 7, 'price' => 0]
            );

            // Public self-registration always creates a member account; staff accounts
            // are created by an administrator or the seeder.
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'student_id' => $data['student_id'],
                'password' => Hash::make($data['password']),
                'role' => 'member',
                'approved_at' => null,
            ]);

            // Paid tiers remain available as self-service upgrades.
            $memberships->assign($user, $basicTier, months: 12);

            return $user;
        });

        return redirect()->route('login')
            ->with('success', 'Registration submitted. You can log in after an admin approves your account.');
    }

    public function logout(): RedirectResponse
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('home');
    }
}
