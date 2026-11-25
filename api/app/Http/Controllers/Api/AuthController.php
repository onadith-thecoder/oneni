<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Only the safe fields are mass-assigned; role, status and consent are set by the server.
        $user = new User(Arr::only($data, [
            'first_name', 'last_name', 'email', 'password', 'institution_name', 'institution_type',
        ]));
        $user->role_id = Role::where('name', $data['role'])->value('id');
        $user->account_status = 'pending';
        $user->consent_accepted_at = now();
        $user->save();

        Audit::log('user.registered', $user, $user);
        try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e); // registration still succeeds; the user can request a new link
            }

        return $this->tokenResponse($user, 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $email = Str::lower(trim((string) $request->input('email')));
        $user = User::with('role')->where('email', $email)->first();

        // Hash a dummy value when the user does not exist, so timing does not reveal which emails are registered.
        $hash = $user?->password ?? Hash::make(Str::random(16));
        $valid = Hash::check((string) $request->input('password'), $hash) && $user !== null;

        if (! $valid) {
            Audit::log('login.failed', $user, null, ['email' => $email]);

            return response()->json(['message' => 'These credentials do not match our records.'], 401);
        }

        if ($user->account_status === 'suspended') {
            Audit::log('login.blocked_suspended', $user);

            return response()->json([
                'message' => 'Your account is suspended. Please contact the administrator.',
                'code' => 'account_suspended',
            ], 403);
        }

        return $this->tokenResponse($user);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => new UserResource($request->user()->load('role'))]);
    }

    private function tokenResponse(User $user, int $status = 200): JsonResponse
    {
        $expiresAt = now()->addMinutes(config('sanctum.expiration') ?? 480);
        $token = $user->createToken('web', ['*'], $expiresAt);

        return response()->json([
            'user' => new UserResource($user->load('role')),
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
        ], $status);
    }
}