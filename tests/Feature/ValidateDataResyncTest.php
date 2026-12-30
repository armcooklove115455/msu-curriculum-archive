<?php

use App\Models\User;
use App\Services\CurriculumCacheService;
use App\Services\GoogleSheetService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery\MockInterface;
use RuntimeException;

uses(LazilyRefreshDatabase::class);

beforeEach(function (): void {
    Cache::forget('curricula.snapshot');
});

test('resync preserves previous snapshot when Google Sheets returns empty data', function (): void {
    $user = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'is_active' => true,
    ]);

    $previousSnapshot = [
        'curricula' => [
            [
                'id' => 'OLD-001',
                'name' => 'หลักสูตรเดิม',
            ],
        ],
        'synced_at' => '2026-12-29T08:00:00+07:00',
    ];

    Cache::forever('curricula.snapshot', $previousSnapshot);

    $this->mock(
        GoogleSheetService::class,
        function (MockInterface $mock): void {
            $mock->shouldReceive('getCurricula')
                ->once()
                ->andReturn([]);
        }
    );

    $this->actingAs($user)
        ->from(route('workspace.validate-data.index'))
        ->post(route('workspace.validate-data.resync'))
        ->assertRedirect(route('workspace.validate-data.index'))
        ->assertSessionHas(
            'error',
            'ไม่สามารถซิงค์ข้อมูลจาก Google Sheets ได้ ข้อมูลเดิมยังคงอยู่ กรุณาลองใหม่อีกครั้ง'
        );

    expect(app(CurriculumCacheService::class)->getSnapshot())
        ->toBe($previousSnapshot);
});

test('resync preserves previous snapshot when Google Sheets throws an exception', function (): void {
    $user = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'is_active' => true,
    ]);

    $previousSnapshot = [
        'curricula' => [
            [
                'id' => 'OLD-002',
                'name' => 'หลักสูตรสำรอง',
            ],
        ],
        'synced_at' => '2026-12-29T08:00:00+07:00',
    ];

    Cache::forever('curricula.snapshot', $previousSnapshot);

    $this->mock(
        GoogleSheetService::class,
        function (MockInterface $mock): void {
            $mock->shouldReceive('getCurricula')
                ->once()
                ->andThrow(new RuntimeException('Internal Google API error'));
        }
    );

    $this->actingAs($user)
        ->from(route('workspace.validate-data.index'))
        ->post(route('workspace.validate-data.resync'))
        ->assertRedirect(route('workspace.validate-data.index'))
        ->assertSessionHas(
            'error',
            'ไม่สามารถซิงค์ข้อมูลจาก Google Sheets ได้ ข้อมูลเดิมยังคงอยู่ กรุณาลองใหม่อีกครั้ง'
        );

    expect(app(CurriculumCacheService::class)->getSnapshot())
        ->toBe($previousSnapshot);
});

test('resync updates snapshot when Google Sheets returns valid data', function (): void {
    $user = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'is_active' => true,
    ]);

    $curricula = [
        [
            'id' => 'NEW-001',
            'faculty' => 'คณะวิทยาศาสตร์',
            'name' => 'หลักสูตรใหม่',
            'degree_level' => 'ปริญญาตรี',
        ],
    ];

    $this->mock(
        GoogleSheetService::class,
        function (MockInterface $mock) use ($curricula): void {
            $mock->shouldReceive('getCurricula')
                ->once()
                ->andReturn($curricula);
        }
    );

    $this->actingAs($user)
        ->from(route('workspace.validate-data.index'))
        ->post(route('workspace.validate-data.resync'))
        ->assertRedirect(route('workspace.validate-data.index'))
        ->assertSessionHas(
            'success',
            'ซิงค์ข้อมูลล่าสุดจาก Google Sheets เรียบร้อยแล้ว'
        );

    $snapshot = app(CurriculumCacheService::class)->getSnapshot();

    expect($snapshot['curricula'])->toBe($curricula)
        ->and($snapshot['synced_at'])->not->toBeNull();
});
