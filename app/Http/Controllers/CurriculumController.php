<?php

namespace App\Http\Controllers;

use App\Models\Curriculum;
use App\Services\CurriculumCacheService;
use Illuminate\View\View;

class CurriculumController extends Controller
{
    public function __construct(public CurriculumCacheService $curriculumCacheService) {}

    public function index(): View
    {
        $rows = $this->curriculumCacheService->getSnapshot()['curricula'];

        $curricula = collect($rows)->map(
            fn (array $row): Curriculum => Curriculum::fromArray($row)
        );

        $faculties = $curricula
            ->pluck('faculty')
            ->filter(fn (?string $faculty): bool => filled($faculty))
            ->unique()
            ->values();

        $degreeLevels = $curricula
            ->pluck('degree_level')
            ->filter(fn (?string $degreeLevel): bool => filled($degreeLevel))
            ->unique()
            ->values();

        return view('curricula.index', [
            'curricula' => $curricula,
            'curriculumCount' => $curricula->count(),
            'faculties' => $faculties,
            'degreeLevels' => $degreeLevels,
        ]);
    }
}
