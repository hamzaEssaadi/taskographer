<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * Show the login page, or redirect authenticated users.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        $user = $request->user() ?? $this->userFromToken($request);

        if ($user instanceof User) {
            return redirect()->route($this->homeRouteFor($user));
        }

        return Inertia::render('Auth/Login');
    }

    /**
     * Authenticate a user and redirect them to their home page.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $token = JWTAuth::fromUser($user);

        return redirect()
            ->route($this->homeRouteFor($user))
            ->withCookie(cookie('jwt_token', (string) $token, (int) config('jwt.ttl')));
    }

    /**
     * Log the user out by clearing the JWT cookie.
     */
    public function destroy(Request $request): RedirectResponse
    {
        return redirect()
            ->route('home')
            ->withCookie(cookie()->forget('jwt_token'));
    }

    /**
     * Resolve the user identified by the JWT cookie, if any.
     */
    private function userFromToken(Request $request): ?User
    {
        $token = $request->cookie('jwt_token');

        if (! $token) {
            return null;
        }

        return User::fromToken($token);
    }

    private function homeRouteFor(User $user): string
    {
        return $user->is_admin ? 'employees.index' : 'dashboard';
    }
}
