<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * Authenticate a user and return a JWT for API clients.
     */
    public function store(Request $request): JsonResponse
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

        return response()->json([
            'token' => JWTAuth::fromUser($user),
            'user' => $this->userPayload($user),
        ]);
    }

    /**
     * Return the authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userPayload($request->user()),
        ]);
    }

    /**
     * Invalidate the current JWT.
     */
    public function destroy(Request $request): JsonResponse
    {
        try {
            JWTAuth::setToken((string) $request->bearerToken())->invalidate();
        } catch (JWTException) {
            // Token was already invalid or expired; nothing to do.
        }

        return response()->json(['message' => 'Logged out.']);
    }

    /**
     * @return array{id: int, name: string, email: string, is_admin: bool, employee_type: string|null, full_name: string|null}
     */
    private function userPayload(User $user): array
    {
        $user->loadMissing('employee');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_admin' => $user->is_admin,
            'employee_type' => $user->employee?->type?->value,
            'full_name' => $user->employee?->full_name,
        ];
    }
}
