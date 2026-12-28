<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\LoginLinkMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class EmailLoginController extends Controller
{
    private const TOKEN_CACHE_PREFIX = 'email_login:';

    private const TOKEN_LOCK_PREFIX = 'email_login_lock:';

    private const LINK_EXPIRES_MINUTES = 15;

    private const VERIFIED_EXPIRES_MINUTES = 5;

    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($validated['email']));

        $previousTokenHash = $request->session()->pull('email_login_token');

        if (
            is_string($previousTokenHash)
            && $this->isTokenHash($previousTokenHash)
        ) {
            Cache::forget($this->cacheKey($previousTokenHash));
        }

        $request->session()->forget('email_login_confirmation');

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('is_active', true)
            ->first();

        if (! $user) {
            return redirect()->route('login')
                ->with('status', $this->sendStatusMessage());
        }

        $token = Str::random(64);
        $tokenHash = hash('sha256', $token);

        $cacheKey = $this->cacheKey($tokenHash);

        Cache::put($cacheKey, [
            'status' => 'pending',
            'user_id' => $user->id,
            'email' => $email,
        ], now()->addMinutes(self::LINK_EXPIRES_MINUTES));

        $verifyUrl = URL::temporarySignedRoute(
            'auth.email.verify',
            now()->addMinutes(self::LINK_EXPIRES_MINUTES),
            [
                'email' => $email,
                'token' => $token,
            ],
        );

        try {
            Mail::to($email)->send(new LoginLinkMail($verifyUrl));
        } catch (Throwable $e) {
            report($e);

            Cache::forget($cacheKey);

            return redirect()->route('login')
                ->withInput()
                ->with('error', 'ไม่สามารถส่งอีเมลได้ในขณะนี้ กรุณาลองใหม่อีกครั้ง');
        }

        $request->session()->put('email_login_token', $tokenHash);

        return redirect()->route('login')
            ->with('status', $this->sendStatusMessage());
    }

    public function verify(Request $request): View|RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            return $this->denyVerification();
        }

        $email = strtolower(trim((string) $request->query('email', '')));
        $token = (string) $request->query('token', '');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || $token === '') {
            return $this->denyVerification();
        }

        $tokenHash = hash('sha256', $token);
        $data = Cache::get($this->cacheKey($tokenHash));

        if (
            ! is_array($data)
            || ($data['status'] ?? null) !== 'pending'
            || ! hash_equals((string) ($data['email'] ?? ''), $email)
        ) {
            return $this->denyVerification();
        }

        $user = User::find($data['user_id'] ?? null);

        if (
            ! $user
            || ! $user->isActive()
            || strtolower(trim($user->email)) !== $email
        ) {
            return $this->denyVerification();
        }

        // เก็บเฉพาะ Hash ไว้ใน Session เพื่อรอยืนยันผ่าน POST
        $request->session()->put('email_login_confirmation', $tokenHash);

        return view('auth.email-confirm');
    }

    public function confirm(Request $request): RedirectResponse
    {
        // อ่าน Token โดยยังไม่ลบออกจาก Session
        $tokenHash = (string) $request->session()->get(
            'email_login_confirmation',
            ''
        );

        if (! $this->isTokenHash($tokenHash)) {
            $request->session()->forget('email_login_confirmation');

            return $this->denyVerification();
        }

        $cacheKey = $this->cacheKey($tokenHash);

        $confirmationResult = Cache::lock($this->lockKey($tokenHash), 10)
            ->get(function () use ($cacheKey): string {

                $data = Cache::get($cacheKey);

                if (
                    ! is_array($data)
                    || ($data['status'] ?? null) !== 'pending'
                ) {
                    return 'invalid';
                }

                $user = User::find($data['user_id'] ?? null);

                if (
                    ! $user
                    || ! $user->isActive()
                    || strtolower(trim($user->email))
                        !== strtolower((string) ($data['email'] ?? ''))
                ) {
                    Cache::forget($cacheKey);

                    return 'invalid';
                }

                // บันทึกสถานะยืนยันอีเมล หากยังไม่เคยยืนยัน
                if ($user->email_verified_at === null) {
                    $user->forceFill([
                        'email_verified_at' => now(),
                    ])->save();
                }

                // เปลี่ยน Token จาก pending เป็น verified
                Cache::put($cacheKey, [
                    'status' => 'verified',
                    'user_id' => $user->id,
                ], now()->addMinutes(self::VERIFIED_EXPIRES_MINUTES));

                return 'confirmed';
            });

        // Lock ยังไม่พร้อม ให้เก็บ Token ไว้ใน Session ก่อน
        if ($confirmationResult === false) {
            return redirect()->route('login')
                ->with(
                    'error',
                    'ระบบกำลังประมวลผลคำขอ กรุณาเปิดลิงก์จากอีเมลอีกครั้ง'
                );
        }

        // เมื่อ Lock ทำงานแล้ว จึงลบ Token ออกจาก Session
        $request->session()->forget('email_login_confirmation');

        if ($confirmationResult !== 'confirmed') {
            return $this->denyVerification();
        }

        return redirect()->route('login')
            ->with(
                'status',
                'ยืนยันลิงก์สำเร็จแล้ว กรุณากลับไปยังหน้าที่ใช้ขอลิงก์เพื่อเข้าสู่ระบบ'
            );
    }

    public function status(Request $request): JsonResponse
    {
        $tokenHash = (string) $request->session()->get('email_login_token', '');

        if (! $this->isTokenHash($tokenHash)) {
            $request->session()->forget('email_login_token');

            return response()->json([
                'authenticated' => false,
            ]);
        }

        $cacheKey = $this->cacheKey($tokenHash);

        $result = Cache::lock($this->lockKey($tokenHash), 10)
            ->get(function () use ($cacheKey): array {
                $data = Cache::get($cacheKey);

                if (! is_array($data)) {
                    return ['status' => 'expired'];
                }

                if (($data['status'] ?? null) === 'pending') {
                    return ['status' => 'pending'];
                }

                if (($data['status'] ?? null) !== 'verified') {
                    Cache::forget($cacheKey);

                    return ['status' => 'expired'];
                }

                Cache::forget($cacheKey);

                return [
                    'status' => 'verified',
                    'user_id' => $data['user_id'] ?? null,
                ];
            });

        // หาก Lock ยังไม่พร้อม ให้หน้า Login ตรวจสอบใหม่ในรอบถัดไป
        if ($result === false || ($result['status'] ?? null) === 'pending') {
            return response()->json([
                'authenticated' => false,
                'pending' => true,
            ]);
        }

        $request->session()->forget('email_login_token');

        if (($result['status'] ?? null) !== 'verified') {
            return response()->json([
                'authenticated' => false,
            ]);
        }

        // ตรวจสอบบัญชีและสถานะ Active ซ้ำก่อน Login
        $user = User::find($result['user_id'] ?? null);

        if (! $user || ! $user->isActive()) {
            return response()->json([
                'authenticated' => false,
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'authenticated' => true,
            'redirect' => route('workspace.curricula.index'),
        ]);
    }

    private function sendStatusMessage(): string
    {
        return 'หากอีเมลนี้มีบัญชีที่เปิดใช้งาน ระบบจะส่งลิงก์สำหรับเข้าสู่ระบบให้ กรุณาตรวจสอบกล่องจดหมาย';
    }

    private function denyVerification(): RedirectResponse
    {
        return redirect()->route('login')
            ->with('error', 'ลิงก์เข้าสู่ระบบไม่ถูกต้อง หมดอายุ หรือถูกใช้งานแล้ว กรุณาขอลิงก์ใหม่');
    }

    private function cacheKey(string $tokenHash): string
    {
        return self::TOKEN_CACHE_PREFIX . $tokenHash;
    }

    private function lockKey(string $tokenHash): string
    {
        return self::TOKEN_LOCK_PREFIX . $tokenHash;
    }

    private function isTokenHash(string $tokenHash): bool
    {
        return preg_match('/\A[a-f0-9]{64}\z/', $tokenHash) === 1;
    }
}
