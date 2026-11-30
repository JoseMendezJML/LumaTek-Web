<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\Company;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 900; // 15 minutos

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request) {
            $role = Role::where('name', 'company_admin')
                ->firstOrFail();

            $company = Company::create([
                'name' => $request->company_name,
                'email' => $request->email,
                'status' => 'active',
            ]);

            $user = User::create([
                'company_id' => $company->id,
                'role_id' => $role->id,
                'is_company_owner' => true,
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'status' => 'active',
                ...User::termsAcceptance(),
            ]);

            $freePlan = Plan::where(
                'slug',
                'free'
            )->firstOrFail();

            Subscription::create([
                'company_id' => $company->id,
                'plan_id' => $freePlan->id,
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => null,
                'auto_renew' => false,
            ]);

            return $user;
        });

        $delivery = app(\App\Services\VerificationMail::class)->send($user);

        return response()->json([
            'message' => $delivery === 'submitted'
                ? 'Cuenta creada. Se solicitó el envío del correo de verificación; esto no confirma su entrega. Revisa también spam.'
                : 'Cuenta creada, pero no se pudo solicitar el envío del correo. Puedes reintentarlo desde la página de verificación; no registres otra cuenta.',
            'verification_status' => $delivery === 'submitted' ? 'pending' : 'delivery_failed',
            'verification_url' => route('verification.notice'),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $key = $this->loginThrottleKey(
            $request->email,
            $request->ip()
        );

        if (
            RateLimiter::tooManyAttempts(
                $key,
                self::MAX_LOGIN_ATTEMPTS
            )
        ) {
            $seconds = RateLimiter::availableIn($key);

            return response()->json([
                'message' => 'Demasiados intentos fallidos. Intenta nuevamente más tarde.',
                'retry_after_seconds' => $seconds,
            ], 429);
        }

        $user = User::where('email', $request->email)->first();

        if (
            ! $user ||
            ! Hash::check($request->password, $user->password)
        ) {
            RateLimiter::hit(
                $key,
                self::LOCKOUT_SECONDS
            );

            $remaining = RateLimiter::remaining(
                $key,
                self::MAX_LOGIN_ATTEMPTS
            );

            return response()->json([
                'message' => 'Correo o contraseña incorrectos.',
                'attempts_remaining' => $remaining,
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'message' => 'La cuenta se encuentra inactiva.',
            ], 403);
        }

        $user->loadMissing(
            'company'
        );

        if ($user->role?->name !== 'superadmin') {
            if ($user->company?->status !== 'active') {
                return response()->json(['message' => 'La empresa se encuentra suspendida.'], 403);
            }
            $user->company?->syncUserPlanRestrictions();
        }

        $user->refresh();

        if ($user->plan_restricted && $user->role?->name !== 'superadmin') {
            return response()->json([
                'message' => 'Tu cuenta está restringida por el plan actual de la empresa. '
                    .'Contacta al propietario o renueva el plan Pro.',
            ], 403);
        }

        if (! $user->hasVerifiedEmail()) {
            return response()->json([
                'code' => 'email_verification_required',
                'verification_url' => route('verification.notice'),
                'message' => 'Debes verificar tu correo electrónico antes de iniciar sesión.',
            ], 403);
        }

        RateLimiter::clear($key);

        $token = JWTAuth::fromUser($user);

        return response()->json([
            'message' => 'Inicio de sesión correcto.',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => (int) config('jwt.ttl') * 60,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'company_id' => $user->company_id,
                'role' => $user->role?->name,
            ],
        ]);
    }

    /**
     * Inicio de sesión para la aplicación web.
     *
     * Crea una sesión Laravel para proteger las rutas web
     * y también devuelve el JWT utilizado por las peticiones API.
     */
    public function webLogin(
        LoginRequest $request
    ): JsonResponse {

        $key = $this->loginThrottleKey(
            $request->email,
            $request->ip()
        );

        /*
    |--------------------------------------------------------------------------
    | Bloqueo por demasiados intentos
    |--------------------------------------------------------------------------
    */

        if (
            RateLimiter::tooManyAttempts(
                $key,
                self::MAX_LOGIN_ATTEMPTS
            )
        ) {

            $seconds =
                RateLimiter::availableIn(
                    $key
                );

            return response()->json([
                'message' => 'Demasiados intentos fallidos. Intenta nuevamente más tarde.',

                'retry_after_seconds' => $seconds,
            ], 429);
        }

        /*
    |--------------------------------------------------------------------------
    | Buscar usuario
    |--------------------------------------------------------------------------
    */

        $user =
            User::where(
                'email',
                $request->email
            )->first();

        /*
    |--------------------------------------------------------------------------
    | Validar credenciales
    |--------------------------------------------------------------------------
    */

        if (
            ! $user
            ||
            ! Hash::check(
                $request->password,
                $user->password
            )
        ) {

            RateLimiter::hit(
                $key,
                self::LOCKOUT_SECONDS
            );

            $remaining =
                RateLimiter::remaining(
                    $key,
                    self::MAX_LOGIN_ATTEMPTS
                );

            return response()->json([
                'message' => 'Correo o contraseña incorrectos.',

                'attempts_remaining' => $remaining,
            ], 401);
        }

        /*
    |--------------------------------------------------------------------------
    | Cuenta activa
    |--------------------------------------------------------------------------
    */

        if ($user->status !== 'active') {

            return response()->json([
                'message' => 'La cuenta se encuentra inactiva.',
            ], 403);
        }

        $user->loadMissing(
            'company'
        );

        if ($user->role?->name !== 'superadmin') {
            if ($user->company?->status !== 'active') {
                return response()->json(['message' => 'La empresa se encuentra suspendida.'], 403);
            }
            $user->company?->syncUserPlanRestrictions();
        }

        $user->refresh();

        if ($user->plan_restricted && $user->role?->name !== 'superadmin') {

            return response()->json([
                'message' => 'Tu cuenta está restringida por el plan actual de la empresa. '
                    .'Contacta al propietario o renueva el plan Pro.',
            ], 403);
        }

        /*
    |--------------------------------------------------------------------------
    | Correo verificado
    |--------------------------------------------------------------------------
    */

        if (! $user->hasVerifiedEmail()) {

            return response()->json([
                'code' => 'email_verification_required',
                'verification_url' => route('verification.notice'),
                'message' => 'Debes verificar tu correo electrónico antes de iniciar sesión.',
            ], 403);
        }

        /*
    |--------------------------------------------------------------------------
    | Inicio de sesión web
    |--------------------------------------------------------------------------
    */

        Auth::guard('web')->login(
            $user,
            $request->boolean('remember')
        );

        $request
            ->session()
            ->regenerate();

        /*
    |--------------------------------------------------------------------------
    | Limpiar intentos fallidos
    |--------------------------------------------------------------------------
    */

        RateLimiter::clear(
            $key
        );

        /*
    |--------------------------------------------------------------------------
    | JWT para las peticiones API actuales
    |--------------------------------------------------------------------------
    */

        $token =
            JWTAuth::fromUser(
                $user
            );

        $user->loadMissing(
            'role'
        );

        return response()->json([
            'message' => 'Inicio de sesión correcto.',

            'access_token' => $token,

            'token_type' => 'Bearer',

            'expires_in' => (int) config('jwt.ttl') * 60,

            'user' => [
                'id' => $user->id,

                'name' => $user->name,

                'email' => $user->email,

                'company_id' => $user->company_id,

                'role' => $user->role?->name,
            ],
        ]);
    }

    public function webLogout(
        Request $request
    ): JsonResponse {

        Auth::guard('web')->logout();

        $request
            ->session()
            ->invalidate();

        $request
            ->session()
            ->regenerateToken();

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    public function forgotPassword(
        ForgotPasswordRequest $request
    ): JsonResponse {

        $email = strtolower(trim($request->email));

        $status = Password::sendResetLink([
            'email' => $email,
        ]);

        if ($status === Password::RESET_THROTTLED) {
            return response()->json([
                'message' => 'Espera antes de solicitar otro enlace de recuperación.',
            ], 429);
        }

        return response()->json([
            'message' => 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.',
        ]);
    }

    public function resetPassword(
        ResetPasswordRequest $request
    ): JsonResponse {
        $status = Password::reset(
            [
                'email' => $request->email,
                'password' => $request->password,
                'password_confirmation' => $request->password_confirmation,
                'token' => $request->token,
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'auth_version' => (string) Str::uuid(),
                ]);

                $user->setRememberToken(
                    Str::random(60)
                );

                $user->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'La contraseña fue actualizada correctamente.',
            ]);
        }

        return response()->json([
            'message' => 'El enlace o token de recuperación no es válido o ha expirado.',
        ], 422);
    }

    private function loginThrottleKey(
        string $email,
        ?string $ip
    ): string {
        return 'login:'
            .strtolower($email)
            .'|'
            .($ip ?? 'unknown');
    }
}
