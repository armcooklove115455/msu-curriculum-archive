<?php

namespace App\Http\Controllers;

use App\Services\CurriculumCacheService;
use App\Services\CurriculumValidationService;
use App\Services\GoogleSheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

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

        $selectedType = $request->string('type')->toString();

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
        try {
            // อ่านข้อมูลจาก Google Sheets
            $curricula = $this->googleSheetService->getCurricula();

            // ป้องกันข้อมูลว่างเขียนทับ Snapshot เดิม
            if ($curricula === []) {
                throw new RuntimeException(
                    'Google Sheets returned no curriculum rows.'
                );
            }

            // บันทึกเมื่อผ่านการตรวจสอบแล้วเท่านั้น
            $this->cacheService->storeSnapshot($curricula);

        } catch (Throwable $exception) {
            // บันทึกรายละเอียดข้อผิดพลาดไว้ใน Log
            report($exception);

            // ไม่เปิดเผยรายละเอียดภายในให้ผู้ใช้งานเห็น
            return back()->with(
                'error',
                'ไม่สามารถซิงค์ข้อมูลจาก Google Sheets ได้ ข้อมูลเดิมยังคงอยู่ กรุณาลองใหม่อีกครั้ง'
            );
        }

        return back()->with(
            'success',
            'ซิงค์ข้อมูลล่าสุดจาก Google Sheets เรียบร้อยแล้ว'
        );
    }
}
