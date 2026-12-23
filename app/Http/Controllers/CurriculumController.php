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

        return view('curricula.index', [
            'curricula' => $curricula,
            'curriculumCount' => $curricula->count(),
        ]);
    }
}