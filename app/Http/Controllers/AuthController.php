<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\EmailVerificationCode;
use App\Mail\OtpMail;
use App\Mail\PasswordResetMail;
use Psr\Http\Client\NetworkExceptionInterface;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Tymon\JWTAuth\Exceptions\JWTException;
use App\Services\ActivityLogService;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'email_verified' => false,
        ]);

        $this->sendOtp($user);

        return response()->json(['message' => 'Registrasi berhasil. Silakan cek email Anda untuk kode verifikasi.', 'email' => $user->email], 201);
    }

    protected function sendOtp($user)
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        EmailVerificationCode::create([
            'email' => $user->email,
            'code' => $code,
            'expiry_time' => Carbon::now()->addMinutes(15),
        ]);

        Mail::to($user->email)->send(new OtpMail($code));
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'code' => 'required|string|size:6',
        ]);

        $verification = EmailVerificationCode::where('email', $request->email)
            ->where('code', $request->code)
            ->where('is_used', false)
            ->where('expiry_time', '>', Carbon::now())
            ->first();

        if (!$verification) {
            return response()->json(['message' => 'Kode OTP salah atau kedaluwarsa.'], 400);
        }

        $user = User::where('email', $request->email)->first();
        abort_unless($user->is_active, 403, 'Akun Anda dinonaktifkan.');
        $user->email_verified = true;
        $user->email_verified_at = Carbon::now();
        $user->save();

        $verification->is_used = true;
        $verification->save();

        // Auto login after verification
        $token = auth('api')->login($user);

        return $this->respondWithToken($token, $user);
    }

    public function resendOtp(Request $request)
    {
        $request->validate(['email' => 'required|email|exists:users,email']);

        $throttleKey = 'resend-otp:' . $request->email;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return response()->json(['message' => 'Terlalu banyak permintaan. Coba lagi dalam ' . $seconds . ' detik.'], 429);
        }

        RateLimiter::hit($throttleKey, 3600); // 5 attempts per hour

        $user = User::where('email', $request->email)->first();

        if ($user->email_verified) {
            return response()->json(['message' => 'Email sudah terverifikasi.'], 400);
        }

        $this->sendOtp($user);

        return response()->json(['message' => 'Kode OTP baru telah dikirim.']);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::lower($request->input('email')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return response()->json(['message' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam ' . $seconds . ' detik.'], 429);
        }

        try {
            if (! $token = auth('api')->attempt($credentials)) {
                RateLimiter::hit($throttleKey);
                if ($user = User::where('email', $request->input('email'))->first()) {
                     ActivityLogService::logFailedLogin($user);
                }
                return response()->json(['message' => 'Kredensial salah'], 401);
            }
        } catch (JWTException $e) {
            return response()->json(['message' => 'Tidak dapat membuat token'], 500);
        }

        $user = auth('api')->user();

        // Bypass email verification for admin users
        if (!$user->email_verified && !$user->is_admin) {
            auth('api')->logout();
            return response()->json(['message' => 'Email belum diverifikasi.', 'email' => $user->email, 'needs_verification' => true], 403);
        }

        RateLimiter::clear($throttleKey);

        if (!$user->is_active) {
            auth('api')->logout();
            return response()->json(['message' => 'Akun Anda dinonaktifkan. Silakan hubungi admin.'], 403);
        }

        return $this->respondWithToken($token, $user);
    }

    public function redirectToGoogle()
    {
        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret')) || blank(config('services.google.redirect'))) {
            return response()->json(['message' => 'Login Google belum dikonfigurasi. Silakan masuk dengan email.'], 503);
        }

        $url = Socialite::driver('google')->redirect()->getTargetUrl();

        return response()->json(['url' => $url])->header('Cache-Control', 'no-store');
    }

    public function handleGoogleCallback(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string'],
            'state' => ['required', 'string'],
        ]);

        try {
            $socialUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return response()->json(['message' => 'Sesi login Google tidak valid atau sudah berakhir. Silakan mulai lagi.'], 419);
        } catch (NetworkExceptionInterface $e) {
            Log::warning('Google OAuth connection failed', [
                'host' => $e->getRequest()->getUri()->getHost(),
            ]);

            return response()->json(['message' => 'Server TeknoNalar gagal terhubung ke Google. Coba lagi atau masuk dengan email.'], 503);
        } catch (RequestException $e) {
            $status = method_exists($e, 'getResponse') ? $e->getResponse()?->getStatusCode() : null;
            Log::warning('Google OAuth request failed', ['status' => $status]);

            return response()->json(['message' => 'Google gagal memverifikasi login. Silakan mulai lagi.'], 502);
        }

        $email = Str::lower((string) $socialUser->getEmail());
        $googleId = $socialUser->getId();
        if (!$email || !$googleId || ($socialUser->getRaw()['email_verified'] ?? false) !== true) {
            return response()->json(['message' => 'Akun Google harus memiliki email yang sudah terverifikasi.'], 403);
        }

        $user = User::firstOrNew(['email' => $email], [
            'name' => $socialUser->getName() ?: $email,
            'is_active' => true,
        ]);

        if (!$user->is_active) {
            return response()->json(['message' => 'Akun Anda dinonaktifkan. Silakan hubungi admin.'], 403);
        }

        if ($user->google_id && $user->google_id !== $googleId) {
            return response()->json(['message' => 'Email ini sudah terhubung ke akun Google lain.'], 403);
        }

        if ($user->exists && !$user->email_verified) {
            // Credentials set before proof of email ownership cannot survive account linking.
            $user->password = null;
            EmailVerificationCode::where('email', $email)->delete();
        }

        $user->forceFill([
            'google_id' => $googleId,
            'profile_picture_url' => $socialUser->getAvatar(),
            'email_verified' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $token = auth('api')->login($user);

        return $this->respondWithToken($token, $user)->header('Cache-Control', 'no-store');
    }

    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $throttleKey = 'forgot-password:' . Str::lower($request->email) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return response()->json(['message' => 'Terlalu banyak permintaan reset. Coba lagi dalam ' . $seconds . ' detik.'], 429);
        }
        RateLimiter::hit($throttleKey, 3600);

        $user = User::where('email', $request->email)->first();
        $payload = [
            'message' => 'Jika email terdaftar, kode reset password telah dikirim.',
        ];

        if ($user && !empty($user->password)) {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => Hash::make($code),
                    'created_at' => Carbon::now(),
                ]
            );

            try {
                Mail::to($user->email)->send(new PasswordResetMail($code));
            } catch (\Exception $e) {
                Log::error('Failed to send password reset mail: ' . $e->getMessage());
            }

            Log::info('Password reset code generated', ['email' => $user->email]);

        }

        return response()->json($payload);
    }

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'size:6'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $validated['email'])->first();
        if (
            !$record
            || Carbon::parse($record->created_at)->addMinutes(15)->isPast()
            || !Hash::check($validated['code'], $record->token)
        ) {
            return response()->json(['message' => 'Kode reset salah atau kedaluwarsa.'], 400);
        }

        $user = User::where('email', $validated['email'])->first();
        if (!$user) {
            return response()->json(['message' => 'Kode reset salah atau kedaluwarsa.'], 400);
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

        return response()->json(['message' => 'Password berhasil diubah. Silakan login dengan password baru.']);
    }

    public function logout()
    {
        auth('api')->logout();

        return response()->json(['message' => 'Logout berhasil']);
    }

    protected function respondWithToken($token, $user)
    {
        $user->last_login_at = now();
        $user->save();
        ActivityLogService::logGeneric('login', User::class, $user->id, null, null, 'Masuk ke TeknoNalar');

        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user' => $user,
            'is_super_admin' => $user->isSuperAdmin(),
        ]);
    }
}
