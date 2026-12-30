<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleSocialiteUser;
use Throwable;

class GoogleLoginController extends Controller
{
    public function redirect(): RedirectResponse
    {
        $hostedDomain = trim(
            (string) config('services.google.hosted_domain')
        );

        $google = Socialite::driver('google');

        // จำกัดโดเมนเฉพาะเมื่อกำหนดค่าไว้
        if ($hostedDomain !== '') {
            $google->with([
                'hd' => $hostedDomain,
            ]);
        }

        return $google->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return redirect()->route('login')
                ->with('error', 'เซสชันหมดอายุหรือไม่ถูกต้อง กรุณาเข้าสู่ระบบใหม่อีกครั้ง');
        } catch (Throwable) {
            return redirect()->route('login')
                ->with('error', 'ไม่สามารถเข้าสู่ระบบด้วย Google ได้ กรุณาลองใหม่อีกครั้ง');
        }

        if (! $googleUser instanceof GoogleSocialiteUser) {
            return $this->denyAccess();
        }

        $googleClaims = $googleUser->getRaw();

        $googleId = trim((string) $googleUser->getId());
        $email = strtolower(trim((string) $googleUser->getEmail()));

        $hostedDomain = strtolower(
            trim((string) config('services.google.hosted_domain'))
        );

        $googleHostedDomain = strtolower(
            trim((string) ($googleClaims['hd'] ?? ''))
        );

        $emailDomain = strtolower(
            substr(strrchr($email, '@') ?: '', 1)
        );

        $emailVerified = filter_var(
            $googleClaims['email_verified'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        // ถ้าไม่ได้กำหนด Hosted Domain จะอนุญาตทุกโดเมน
        $domainIsAllowed = $hostedDomain === ''
            || (
                $googleHostedDomain === $hostedDomain
                && $emailDomain === $hostedDomain
            );

        if (
            $googleId === ''
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! $emailVerified
            || ! $domainIsAllowed
        ) {
            return $this->denyAccess();
        }

        // ใช้ Google ID เป็นตัวระบุหลักเมื่อเคยเชื่อมบัญชีแล้ว
        $user = User::query()
            ->where('google_id', $googleId)
            ->first();

        // หากยังไม่เคยเชื่อม ให้ค้นหาบัญชีเจ้าหน้าที่จากอีเมล
        if (! $user) {
            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();

            if (! $user || filled($user->google_id)) {
                return $this->denyAccess();
            }
        }

        if (! $user->isActive()) {
            return $this->denyAccess();
        }

        // เชื่อม Google ID เฉพาะครั้งแรกเท่านั้น
        if (blank($user->google_id)) {
            $user->google_id = $googleId;
            $user->save();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('workspace.curricula.index');
    }

    private function denyAccess(): RedirectResponse
    {
        return redirect()->route('login')
            ->with('error', 'บัญชีนี้ไม่มีสิทธิ์เข้าใช้งานระบบ กรุณาติดต่อผู้ดูแลระบบ');
    }
}
