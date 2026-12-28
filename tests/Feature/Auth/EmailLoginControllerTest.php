<?php

use App\Mail\LoginLinkMail;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

uses(LazilyRefreshDatabase::class);

test('active users can request an email login link', function (): void {
    $user = User::factory()->create([
        'email' => 'staff@msu.ac.th',
        'is_active' => true,
    ]);

    Mail::fake();

    $response = $this->post(route('auth.email.send'), [
        'email' => strtoupper($user->email),
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHas('status')
        ->assertSessionHas('email_login_token');

    $tokenHash = session('email_login_token');

    expect($tokenHash)->toMatch('/\A[a-f0-9]{64}\z/');

    expect(Cache::get("email_login:{$tokenHash}"))
        ->toMatchArray([
            'status' => 'pending',
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

    Mail::assertSent(LoginLinkMail::class, function (LoginLinkMail $mail) use ($user): bool {
        parse_str(
            (string) parse_url($mail->verifyUrl, PHP_URL_QUERY),
            $query
        );

        return ($query['email'] ?? null) === $user->email
            && filled($query['token'] ?? null)
            && filled($query['signature'] ?? null)
            && filled($query['expires'] ?? null);
    });
});

test('unknown users cannot request an email login link', function (): void {
    Mail::fake();

    $this->post(route('auth.email.send'), [
        'email' => 'unknown@msu.ac.th',
    ])
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');

    Mail::assertNothingSent();

    $this->assertGuest();
});

test('inactive users cannot request an email login link', function (): void {
    User::factory()->create([
        'email' => 'inactive@msu.ac.th',
        'is_active' => false,
    ]);

    Mail::fake();

    $this->post(route('auth.email.send'), [
        'email' => 'inactive@msu.ac.th',
    ])
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');

    Mail::assertNothingSent();

    $this->assertGuest();
});

test('valid email links show a confirmation page without logging in', function (): void {
    $user = User::factory()->create([
        'is_active' => true,
    ]);

    $token = Str::random(64);
    $tokenHash = hash('sha256', $token);

    Cache::put("email_login:{$tokenHash}", [
        'status' => 'pending',
        'user_id' => $user->id,
        'email' => $user->email,
    ], now()->addMinutes(15));

    $url = URL::temporarySignedRoute(
        'auth.email.verify',
        now()->addMinutes(15),
        [
            'email' => $user->email,
            'token' => $token,
        ],
    );

    $this->get($url)
        ->assertOk()
        ->assertViewIs('auth.email-confirm')
        ->assertSessionHas('email_login_confirmation', $tokenHash);

    $this->assertGuest();
});

test('invalid signatures are rejected', function (): void {
    $user = User::factory()->create([
        'is_active' => true,
    ]);

    $url = URL::temporarySignedRoute(
        'auth.email.verify',
        now()->addMinutes(15),
        [
            'email' => $user->email,
            'token' => Str::random(64),
        ],
    );

    $this->get($url . '&tampered=1')
        ->assertForbidden();

    $this->assertGuest();
});

test('valid signatures without a valid token are rejected', function (): void {
    $user = User::factory()->create([
        'is_active' => true,
    ]);

    $url = URL::temporarySignedRoute(
        'auth.email.verify',
        now()->addMinutes(15),
        [
            'email' => $user->email,
            'token' => Str::random(64),
        ],
    );

    $this->get($url)
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
});

test('email confirmation changes a pending token to verified only once', function (): void {
    $user = User::factory()->create([
        'is_active' => true,
    ]);

    $token = Str::random(64);
    $tokenHash = hash('sha256', $token);
    $cacheKey = "email_login:{$tokenHash}";

    Cache::put($cacheKey, [
        'status' => 'pending',
        'user_id' => $user->id,
        'email' => $user->email,
    ], now()->addMinutes(15));

    $url = URL::temporarySignedRoute(
        'auth.email.verify',
        now()->addMinutes(15),
        [
            'email' => $user->email,
            'token' => $token,
        ],
    );

    $this->get($url)->assertOk();

    $this->post(route('auth.email.confirm'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $this->assertGuest();

    expect(Cache::get($cacheKey))
        ->toMatchArray([
            'status' => 'verified',
            'user_id' => $user->id,
        ]);

    $this->get($url)
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->post(route('auth.email.confirm'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
});

test('verified email tokens authenticate active users and are consumed', function (): void {
    $user = User::factory()->create([
        'is_active' => true,
    ]);

    $tokenHash = hash('sha256', Str::random(64));

    Cache::put("email_login:{$tokenHash}", [
        'status' => 'verified',
        'user_id' => $user->id,
    ], now()->addMinutes(5));

    $this->withSession([
        'email_login_token' => $tokenHash,
    ])
        ->post(route('auth.email.status'))
        ->assertOk()
        ->assertExactJson([
            'authenticated' => true,
            'redirect' => route('workspace.curricula.index'),
        ]);

    $this->assertAuthenticatedAs($user);

    expect(Cache::get("email_login:{$tokenHash}"))->toBeNull();
});

test('inactive users cannot authenticate with a previously verified token', function (): void {
    $user = User::factory()->create([
        'is_active' => false,
    ]);

    $tokenHash = hash('sha256', Str::random(64));

    Cache::put("email_login:{$tokenHash}", [
        'status' => 'verified',
        'user_id' => $user->id,
    ], now()->addMinutes(5));

    $this->withSession([
        'email_login_token' => $tokenHash,
    ])
        ->post(route('auth.email.status'))
        ->assertOk()
        ->assertExactJson([
            'authenticated' => false,
        ]);

    $this->assertGuest();
});

test('pending email tokens do not authenticate users', function (): void {
    $user = User::factory()->create([
        'is_active' => true,
    ]);

    $tokenHash = hash('sha256', Str::random(64));

    Cache::put("email_login:{$tokenHash}", [
        'status' => 'pending',
        'user_id' => $user->id,
        'email' => $user->email,
    ], now()->addMinutes(15));

    $this->withSession([
        'email_login_token' => $tokenHash,
    ])
        ->post(route('auth.email.status'))
        ->assertOk()
        ->assertExactJson([
            'authenticated' => false,
            'pending' => true,
        ]);

    $this->assertGuest();
});

test('confirmation token remains in session when cache lock is unavailable', function (): void {
    $user = User::factory()->create([
        'is_active' => true,
    ]);

    $tokenHash = hash('sha256', Str::random(64));

    Cache::put("email_login:{$tokenHash}", [
        'status' => 'pending',
        'user_id' => $user->id,
        'email' => $user->email,
    ], now()->addMinutes(15));

    // จำลองว่ามี Request อื่นกำลังถือ Lock อยู่
    $lock = Cache::lock("email_login_lock:{$tokenHash}", 10);

    expect($lock->get())->toBeTrue();

    try {
        $this->withSession([
            'email_login_confirmation' => $tokenHash,
        ])
            ->post(route('auth.email.confirm'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error')
            ->assertSessionHas('email_login_confirmation', $tokenHash);
    } finally {
        $lock->release();
    }

    $this->assertGuest();

    expect(Cache::get("email_login:{$tokenHash}"))
        ->toMatchArray([
            'status' => 'pending',
            'user_id' => $user->id,
        ]);
});