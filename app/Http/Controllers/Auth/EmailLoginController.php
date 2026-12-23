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

class EmailLoginController extends Controller
{
    private const int TOKEN_TTL_MINUTES = 10;

    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'กรุณากรอกอีเมล',
            'email.email' => 'รูปแบบอีเมลไม่ถูกต้อง',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (! $user) {
            return back()
                ->withInput()
                ->with('error', 'ไม่พบบัญชีผู้ใช้นี้ในระบบ');
        }

        $token = Str::random(64);

        Cache::put($this->cacheKey($token), [
            'user_id' => $user->id,
            'approved' => false,
        ], now()->addMinutes(self::TOKEN_TTL_MINUTES));

        $request->session()->put('email_login_token', $token);
        $request->session()->put('email_login_address', $email);

        $verifyUrl = URL::temporarySignedRoute(
            'email.verify',
            now()->addMinutes(self::TOKEN_TTL_MINUTES),
            ['token' => $token]
        );

        Mail::to($user->email)->send(new LoginLinkMail($verifyUrl));

        return redirect()->route('email.waiting');
    }

    public function waiting(Request $request): View|RedirectResponse
    {
        $token = $request->session()->get('email_login_token');

        if (! is_string($token) || ! Cache::has($this->cacheKey($token))) {
            return redirect()->route('login')
                ->with('error', 'คำขอยืนยันตัวตนหมดอายุ กรุณาลองใหม่อีกครั้ง');
        }

        return view('auth.email-waiting', [
            'email' => $request->session()->get('email_login_address'),
        ]);
    }

    // public function verify(string $token): View
    // {
    //     $cacheKey = $this->cacheKey($token);
    //     $payload = Cache::get($cacheKey);

    //     if (! is_array($payload)) {
    //         return view('auth.email-verified', [
    //             'success' => false,
    //             'message' => 'ลิงก์ยืนยันตัวตนหมดอายุหรือถูกใช้งานไปแล้ว',
    //         ]);
    //     }

    //     $payload['approved'] = true;
    //     Cache::put($cacheKey, $payload, now()->addMinutes(2));

    //     return view('auth.email-verified', [
    //         'success' => true,
    //         'message' => 'ยืนยันตัวตนสำเร็จ สามารถกลับไปที่หน้าจอ PC ได้เลย',
    //     ]);
    // }

        public function verify(Request $request, string $token): View|RedirectResponse
    {
        $cacheKey = $this->cacheKey($token);
        $payload = Cache::get($cacheKey);

        if (! is_array($payload)) {
            return view('auth.email-verified', [
                'success' => false,
                'message' => 'ลิงก์ยืนยันตัวตนหมดอายุหรือถูกใช้งานไปแล้ว',
            ]);
        }

        $user = User::find($payload['user_id'] ?? null);

        if (! $user) {
            return view('auth.email-verified', [
                'success' => false,
                'message' => 'ไม่พบบัญชีผู้ใช้ในระบบ',
            ]);
        }

        // อัปเดตสถานะใน Cache เพื่อให้หน้าจอ PC (email-waiting) รับรู้และล็อกอินตามไปด้วย
        $payload['approved'] = true;
        Cache::put($cacheKey, $payload, now()->addMinutes(2));

        if (! $user->email_verified_at) {
            $user->update(['email_verified_at' => now()]);
        }

        // ล็อกอินให้อุปกรณ์ที่กดลิงก์ แล้วพาไปยังหน้า welcome
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/welcome');
    }

    public function status(Request $request): JsonResponse
    {
        $token = $request->session()->get('email_login_token');

        if (! is_string($token)) {
            return response()->json(['status' => 'expired']);
        }

        $cacheKey = $this->cacheKey($token);
        $payload = Cache::get($cacheKey);

        if (! is_array($payload)) {
            $request->session()->forget(['email_login_token', 'email_login_address']);

            return response()->json(['status' => 'expired']);
        }

        if (! ($payload['approved'] ?? false)) {
            return response()->json(['status' => 'pending']);
        }

        $user = User::find($payload['user_id'] ?? null);
        Cache::forget($cacheKey);
        $request->session()->forget(['email_login_token', 'email_login_address']);

        if (! $user) {
            return response()->json(['status' => 'expired']);
        }

        if (! $user->email_verified_at) {
            $user->update(['email_verified_at' => now()]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'status' => 'approved',
            'redirect' => url('/welcome'),
        ]);
    }

    private function cacheKey(string $token): string
    {
        return 'email_login_token:' . hash('sha256', $token);
    }
}