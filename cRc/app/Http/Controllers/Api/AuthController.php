<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TokenLoginRequest;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * API sign-in with a bearer token (Laravel Sanctum, idea from mini-crm). The same accounts as the web login: deleted
 * (soft-deleted) and deactivated users are refused, and there is still no public registration.
 */
class AuthController extends Controller
{
    use ApiResponse;

    public function login(TokenLoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->input('email'))->first();   // SoftDeletes hides deleted agents

        if (! $user || ! $user->getAuthPassword() || ! Hash::check($request->input('password'), $user->getAuthPassword())) {
            return $this->failure('Invalid email or password.', 401);
        }
        if (! $user->isActive()) {
            return $this->failure('Your account has been deactivated.', 403);
        }

        $token = $user->createToken($request->input('device_name') ?: 'api')->plainTextToken;

        return $this->success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in_minutes' => config('sanctum.expiration'),
            'user' => self::userData($user),
        ], 'Signed in.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success(self::userData($request->user()), 'Signed-in user.');
    }

    /** Revokes only the token used for this call. */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(null, 'Signed out.');
    }

    /** @return array{id: int, name: string, email: string, role: string} */
    private static function userData(User $user): array
    {
        return ['id' => $user->user_id, 'name' => $user->full_name, 'email' => $user->email, 'role' => $user->role];
    }
}
