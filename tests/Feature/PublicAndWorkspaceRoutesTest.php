<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('the home route redirects visitors to public curricula', function (): void {
    $this->get(route('home'))
        ->assertRedirect(route('public.curricula.index'));
});

test('public documents render without workspace controls', function (): void {
    $this->get(route('public.documents.index'))
        ->assertOk()
        ->assertSee('id="publicNavbar"', false)
        ->assertDontSee('id="workspaceSidebar"', false)
        ->assertDontSee('เพิ่มเอกสารใหม่');
});

test('guests are redirected to login from workspace routes', function (string $routeName): void {
    $this->get(route($routeName))
        ->assertRedirect(route('login'));
})->with([
            'workspace home' => 'workspace.index',
            'workspace curricula' => 'workspace.curricula.index',
            'workspace documents' => 'workspace.documents.index',
        ]);

test('authenticated users see workspace documents with management controls', function (): void {
    $user = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('workspace.documents.index'))
        ->assertOk()
        ->assertSee('id="workspaceSidebar"', false)
        ->assertSee('เพิ่มเอกสารใหม่');
});

test('inactive users are logged out from workspace routes', function (string $routeName): void {
    $user = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'is_active' => false,
    ]);

    $this->actingAs($user)
        ->get(route($routeName))
        ->assertRedirect(route('login'))
        ->assertSessionHas(
            'error',
            'บัญชีของคุณถูกระงับการใช้งาน กรุณาติดต่อผู้ดูแลระบบ'
        );

    $this->assertGuest();
})->with([
            'workspace home' => 'workspace.index',
            'workspace curricula' => 'workspace.curricula.index',
            'workspace documents' => 'workspace.documents.index',
        ]);

test('authenticated users are redirected from login to workspace', function (): void {
    $user = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('login'))
        ->assertRedirect(route('workspace.curricula.index'));
});