<?php

namespace App\Http\Controllers;

use App\Data\CurriculumSheetRow;
use App\Services\CurriculumCacheService;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CurriculumController extends Controller
{
    public function __construct(public CurriculumCacheService $curriculumCacheService)
    {
    }

    public function publicIndex(): View
    {
        return view('curricula.index', $this->getCurriculumViewData(false));
    }

    public function index(): View
    {
        return view('curricula.index', $this->getCurriculumViewData(true));
    }

    /**
     * @return array{
     *     curricula: Collection<int, CurriculumSheetRow>,
     *     curriculumCount: int,
     *     faculties: Collection<int, string|null>,
     *     degreeLevels: Collection<int, string|null>,
     *     isWorkspace: bool
     * }
     */
    private function getCurriculumViewData(bool $isWorkspace): array
    {
        $rows = $this->curriculumCacheService->getSnapshot()['curricula'];

        $curricula = collect($rows)->map(
            fn(array $row): CurriculumSheetRow => CurriculumSheetRow::fromArray($row)
        );

        $faculties = $curricula
            ->pluck('faculty')
            ->filter(fn(?string $faculty): bool => filled($faculty))
            ->unique()
            ->values();

        $degreeLevels = $curricula
            ->pluck('degree_level')
            ->filter(fn(?string $degreeLevel): bool => filled($degreeLevel))
            ->unique()
            ->values();

        return [
            'curricula' => $curricula,
            'curriculumCount' => $curricula->count(),
            'faculties' => $faculties,
            'degreeLevels' => $degreeLevels,
            'isWorkspace' => $isWorkspace,
        ];
    }
}