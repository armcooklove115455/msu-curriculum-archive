<?php

namespace App\Console\Commands;

use App\Services\CurriculumCacheService;
use App\Services\GoogleSheetService;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class SyncCurricula extends Command
{
    protected $signature = 'curricula:sync';

    protected $description = 'Sync curricula from Google Sheets into the application cache';

    public function handle(
        GoogleSheetService $googleSheetService,
        CurriculumCacheService $curriculumCacheService,
    ): int {
        try {
            $curricula = $googleSheetService->getCurricula();

            if ($curricula === []) {
                throw new RuntimeException('Google Sheets returned no curriculum rows.');
            }

            $curriculumCacheService->storeSnapshot($curricula);
        } catch (Throwable $exception) {
            report($exception);

            $this->error('Curriculum sync failed. The previous cached snapshot was preserved.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Successfully synced %s curricula.',
            number_format(count($curricula))
        ));

        return self::SUCCESS;
    }
}