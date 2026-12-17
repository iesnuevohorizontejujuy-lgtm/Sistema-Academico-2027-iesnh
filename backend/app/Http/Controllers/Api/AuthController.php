<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $identifier = $request->resolvedIdentifier();
        $emailLookup = mb_strtolower($identifier, 'UTF-8');
        $dniDigits = str_contains($identifier, '@')
            ? null
            : preg_replace('/\D+/', '', $identifier);

        $user = User::query()
            ->where(function ($query) use ($identifier, $emailLookup, $dniDigits): void {
                $query->where('userName', $identifier)
                    ->orWhereRaw('LOWER(email) = ?', [$emailLookup]);

                if (is_string($dniDigits) && $dniDigits !== '' && $dniDigits !== $identifier) {
                    $query->orWhere('userName', $dniDigits);
                }
            })
            ->first();

        if ($user === null || ! Hash::check((string) $request->input('password'), $user->password)) {
            return response()->json([
                'message' => 'Credenciales inválidas.',
            ], 401);
        }

        $deviceName = (string) ($request->input('device_name') ?: 'sga-portal');
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'must_change_password' => (bool) $user->must_change_password,
            'roles' => $user->getRoleNames()->values()->all(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'userName' => $user->userName,
                'email' => $user->email,
                'must_change_password' => (bool) $user->must_change_password,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    public function updatePassword(ChangePasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! Hash::check((string) $request->input('current_password'), $user->password)) {
            return response()->json([
                'message' => 'La contraseña actual es incorrecta.',
                'errors' => [
                    'current_password' => ['La contraseña actual es incorrecta.'],
                ],
            ], 422);
        }

        $user->forceFill([
            'password' => (string) $request->input('password'),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        return response()->json([
            'message' => 'Contraseña actualizada correctamente.',
            'must_change_password' => false,
        ]);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        if ($status !== Password::RESET_LINK_SENT) {
            return response()->json([
                'message' => __($status),
            ], 422);
        }

        return response()->json([
            'message' => __($status),
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'must_change_password' => false,
                    'password_changed_at' => now(),
                    'remember_token' => Str::random(60),
                ])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => __($status),
            ], 422);
        }

        return response()->json([
            'message' => __($status),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user()->load(['alumno', 'docente']);

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'userName' => $user->userName,
            'email' => $user->email,
            'must_change_password' => (bool) $user->must_change_password,
            'roles' => $user->getRoleNames()->values()->all(),
            'alumno_id' => $user->alumno?->id,
            'docente_id' => $user->docente?->id,
        ]);
    }
}
