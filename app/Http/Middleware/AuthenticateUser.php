<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateUser
{
    /**
     * Handle an incoming request.
     *
     * Users authenticate via JWT cookie or bearer token.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            return $next($request);
        }

        $user = $this->userFromToken($request);

        if (! $user) {
            return $this->unauthenticated($request);
        }

        Auth::setUser($user);

        return $next($request);
    }

    private function userFromToken(Request $request): ?User
    {
        $token = $request->bearerToken() ?? $request->cookie('jwt_token');

        if (! $token) {
            return null;
        }

        return User::fromToken($token);
    }

    private function unauthenticated(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return redirect()->route('home');
    }
}
