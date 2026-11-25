<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\User;
use App\Notifications\PasswordChanged;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    private const GENERIC = 'If the account exists, an email was sent.';

    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        $email = Str::lower(trim((string) $request->input('email')));
        $user = User::where('email', $email)->first();

        // Suspended accounts cannot reset. The response is identical either way.
        if ($user && $user->account_status !== 'suspended') {
            PasswordBroker::sendResetLink(['email' => $email]);
            Audit::log('password.reset_requested', $user, $user);
        }

        return response()->json(['message' => self::GENERIC]);
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $email = Str::lower(trim((string) $request->input('email')));
        $user = User::where('email', $email)->first();
        $invalid = response()->json(['message' => 'This password reset link is invalid or has expired.'], 422);

        if (! $user || $user->account_status === 'suspended') {
            return $invalid;
        }

        $status = PasswordBroker::reset(
            [
                'email' => $email,
                'token' => $request->input('token'),
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
            ],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password])->save(); // hashed by the model cast
                $user->tokens()->delete();                           // log out everywhere
                Audit::log('password.reset', $user, $user);
                $user->notify(new PasswordChanged());
            }
        );

        return $status === PasswordBroker::PASSWORD_RESET
            ? response()->json(['message' => 'Your password has been reset. Please log in.'])
            : $invalid;
    }

    public function change(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! Hash::check((string) $request->input('current_password'), $user->password)) {
            return response()->json([
                'message' => 'The current password is incorrect.',
                'errors' => ['current_password' => ['The current password is incorrect.']],
            ], 422);
        }

        $user->forceFill(['password' => $request->input('password')])->save();

        // keep this device logged in, log out all the others
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        Audit::log('password.changed', $user, $user);
        $user->notify(new PasswordChanged());

        return response()->json(['message' => 'Password changed. Your other devices were logged out.']);
    }
}