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
use Throwable;

class EmailLoginController extends Controller
{
    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower($validated['email']);
        $token = Str::random(40);

        Cache::put("email_login:{$token}", [
            'status' => 'pending',
            'email' => $email,
        ], now()->addMinutes(15));

        $verifyUrl = URL::temporarySignedRoute(
            'auth.email.verify',
            now()->addMinutes(15),
            [
                'email' => $email,
                'token' => $token,
            ],
        );

        try {
            Mail::to($email)->send(new LoginLinkMail($verifyUrl));
        } catch (Throwable $e) {
            report($e);
            Cache::forget("email_login:{$token}");

            return redirect()->route('login')
                ->withInput()
                ->with('error', 'ไม่สามารถส่งอีเมลได้ในขณะนี้ กรุณาลองใหม่อีกครั้ง');
        }

        $request->session()->put('email_login_token', $token);

        return redirect()->route('login')
            ->with('status', 'ส่งลิงก์สำหรับเข้าสู่ระบบไปยังอีเมลของคุณแล้ว กรุณาตรวจสอบกล่องจดหมาย (หน้านี้จะเปลี่ยนอัตโนมัติเมื่อคุณกดยืนยัน)');
    }

    public function verify(Request $request): RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            return redirect()->route('login')
                ->with('error', 'ลิงก์เข้าสู่ระบบไม่ถูกต้องหรือหมดอายุแล้ว กรุณาขอลิงก์ใหม่อีกครั้ง');
        }

        $email = strtolower((string) $request->query('email', ''));
        $token = (string) $request->query('token', '');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->route('login')
                ->with('error', 'ข้อมูลอีเมลไม่ถูกต้อง');
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => strstr($email, '@', true) ?: $email,
                'email_verified_at' => now(),
            ],
        );

        if ($user->email_verified_at === null) {
            $user->update(['email_verified_at' => now()]);
        }

        if ($token !== '' && Cache::has("email_login:{$token}")) {
            Cache::put("email_login:{$token}", [
                'status' => 'verified',
                'user_id' => $user->id,
            ], now()->addMinutes(5));
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/welcome');
    }

    public function status(Request $request): JsonResponse
    {
        $token = (string) $request->session()->get('email_login_token', '');

        if ($token === '') {
            return response()->json(['authenticated' => false]);
        }

        $data = Cache::get("email_login:{$token}");

        if (! is_array($data) || ($data['status'] ?? null) !== 'verified') {
            return response()->json(['authenticated' => false]);
        }

        Cache::forget("email_login:{$token}");
        $request->session()->forget('email_login_token');

        Auth::loginUsingId($data['user_id']);
        $request->session()->regenerate();

        return response()->json([
            'authenticated' => true,
            'redirect' => url('/welcome'),
        ]);
    }
}