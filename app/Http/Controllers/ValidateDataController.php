<?php

namespace App\Http\Controllers;

use App\Services\CurriculumCacheService;
use App\Services\CurriculumValidationService;
use App\Services\GoogleSheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ValidateDataController extends Controller
{
    public function __construct(
        public CurriculumCacheService $cacheService,
        public CurriculumValidationService $validationService,
        public GoogleSheetService $googleSheetService,
    ) {}

    public function index(Request $request): View
    {
        $snapshot = $this->cacheService->getSnapshot();
        $result = $this->validationService->validateAll($snapshot['curricula']);

        $selectedType = (string) $request->query('type', '');

        $typeMap = [
            '1' => 'typo',
        ];

        $filterType = $typeMap[$selectedType] ?? $selectedType;
        $issues = collect($result['issues']);

        if ($filterType !== '' && $filterType !== 'all') {
            $issues = $issues->where('type', $filterType)->values();
        }

        return view('validate_data.index', [
            'issues' => $issues,
            'summary' => $result['summary'],
            'selectedType' => $selectedType,
            'syncedAt' => $snapshot['synced_at'],
        ]);
    }

    public function resync(): RedirectResponse
    {
        $curricula = $this->googleSheetService->getCurricula();
        $this->cacheService->storeSnapshot($curricula);

        return back()->with('success', 'ซิงค์ข้อมูลล่าสุดจาก Google Sheet เรียบร้อยแล้ว');
    }
}
