<?php

use App\Services\CurriculumCacheService;
use Mockery\MockInterface;

test('curriculum filter options are built from cached data', function () {
    $snapshot = [
        'curricula' => [
            [
                'id' => '10',
                'faculty' => 'คณะวิทยาศาสตร์',
                'name' => 'หลักสูตรวิทยาศาสตรบัณฑิต',
                'degree_level' => 'ปริญญาตรี',
            ],
            [
                'id' => '11',
                'faculty' => 'คณะวิทยาศาสตร์',
                'name' => 'หลักสูตรวิทยาศาสตรมหาบัณฑิต',
                'degree_level' => 'ปริญญาโท',
            ],
            [
                'id' => '12',
                'faculty' => 'คณะศึกษาศาสตร์',
                'name' => 'หลักสูตรศึกษาศาสตรบัณฑิต',
                'degree_level' => 'ปริญญาตรี',
            ],
            [
                'id' => '13',
                'faculty' => '   ',
                'name' => 'หลักสูตรทดสอบ',
                'degree_level' => null,
            ],
        ],
        'synced_at' => null,
    ];

    $this->mock(
        CurriculumCacheService::class,
        function (MockInterface $mock) use ($snapshot): void {
            $mock->shouldReceive('getSnapshot')
                ->once()
                ->andReturn($snapshot);
        }
    );

    $response = $this->get(route('public.curricula.index'));

    $response->assertOk()
        ->assertSee(
            '<option value="คณะวิทยาศาสตร์">คณะวิทยาศาสตร์</option>',
            false
        )
        ->assertSee(
            '<option value="คณะศึกษาศาสตร์">คณะศึกษาศาสตร์</option>',
            false
        )
        ->assertSee(
            '<option value="ปริญญาตรี">ปริญญาตรี</option>',
            false
        )
        ->assertSee(
            '<option value="ปริญญาโท">ปริญญาโท</option>',
            false
        );

    $html = $response->getContent();

    expect(substr_count($html, '<option value="คณะวิทยาศาสตร์">'))->toBe(1)
        ->and(substr_count($html, '<option value="ปริญญาตรี">'))->toBe(1)
        ->and($html)->not->toContain('<option value="   ">');
});
