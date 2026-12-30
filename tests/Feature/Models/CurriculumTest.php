<?php

use App\Models\Curriculum;
use App\Models\Document;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('links multiple documents to curricula in both directions', function (): void {
    $curriculumA = Curriculum::query()->create([
        'faculty' => 'คณะศึกษาศาสตร์',
        'name' => 'หลักสูตร A',
    ]);

    $curriculumB = Curriculum::query()->create([
        'faculty' => 'คณะมนุษยศาสตร์',
        'name' => 'หลักสูตร B',
    ]);

    $documentA = Document::query()->create([
        'title' => 'หนังสือรับรองหลักสูตร ก.พ.',
        'category' => 'ocsc',
    ]);

    $documentB = Document::query()->create([
        'title' => 'หนังสือรับรองหลักสูตร ก.ค.ศ.',
        'category' => 'otepc',
    ]);

    $curriculumA->documents()->attach($documentA->id, [
        'is_current' => true,
    ]);

    $curriculumA->documents()->attach($documentB->id, [
        'is_current' => false,
    ]);

    $curriculumB->documents()->attach($documentA->id, [
        'is_current' => true,
    ]);

    $curriculumA->load('documents');
    $curriculumB->load('documents');
    $documentA->load('curricula');

    expect($curriculumA->documents)->toHaveCount(2);
    expect($curriculumB->documents)->toHaveCount(1);
    expect($documentA->curricula)->toHaveCount(2);

    expect(
        (bool) $curriculumA->documents
            ->firstWhere('id', $documentA->id)
            ->pivot->is_current
    )->toBeTrue();

    expect(
        (bool) $curriculumA->documents
            ->firstWhere('id', $documentB->id)
            ->pivot->is_current
    )->toBeFalse();
});
