<?php

namespace App\Http\Controllers;

use App\Models\Curriculum;
use App\Services\GoogleSheetService;
use Illuminate\View\View;

class CurriculumController extends Controller
{
    public function __construct(public GoogleSheetService $googleSheetService) {}

    public function index(): View
    {
        $rows = $this->googleSheetService->getCurricula();

        $curricula = collect($rows)->map(
            fn (array $row): Curriculum => Curriculum::fromArray($row)
        );

        return view('curricula.index', [
            'curricula' => $curricula,
            'curriculumCount' => $curricula->count(),
        ]);
    }
}