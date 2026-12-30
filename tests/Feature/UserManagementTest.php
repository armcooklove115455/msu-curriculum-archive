<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('IT admin can see correct user roles and account statuses', function (): void {
    $admin = User::factory()->create([
        'name' => 'ผู้ดูแลระบบทดสอบ',
        'email' => 'admin@msu.ac.th',
        'role' => User::ROLE_IT_ADMIN,
        'is_active' => true,
    ]);

    User::factory()->create([
        'name' => 'เจ้าหน้าที่ใช้งานอยู่',
        'email' => 'staff-active@msu.ac.th',
        'role' => User::ROLE_STAFF,
        'is_active' => true,
    ]);

    User::factory()->create([
        'name' => 'เจ้าหน้าที่ถูกระงับ',
        'email' => 'staff-inactive@msu.ac.th',
        'role' => User::ROLE_STAFF,
        'is_active' => false,
    ]);

    $this->actingAs($admin)
        ->get(route('workspace.users.index'))
        ->assertOk()
        ->assertSee('ผู้ดูแลระบบ')
        ->assertSee('เจ้าหน้าที่')
        ->assertSee('ใช้งานอยู่')
        ->assertSee('ระงับการใช้งาน');
});
