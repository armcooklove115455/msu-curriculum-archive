<?php

namespace App\Services;

use Google\Client;
use Google\Service\Sheets;
use RuntimeException;

class GoogleSheetService
{
    public function getCurricula(): array
    {
        $credentialsPath = config(
            'services.google_service_account.credentials_path'
        );

        $spreadsheetId = config('services.google_sheets.spreadsheet_id');
        $sheetName = config('services.google_sheets.sheet_name', 'ชีต1');

        if (! is_string($credentialsPath) || ! is_file($credentialsPath)) {
            throw new RuntimeException(
                'Google service account credentials file not found.'
            );
        }

        if (! is_string($spreadsheetId) || $spreadsheetId === '') {
            throw new RuntimeException('GOOGLE_SHEET_ID is not configured.');
        }

        $client = new Client;
        $client->setAuthConfig($credentialsPath);
        $client->setScopes([Sheets::SPREADSHEETS_READONLY]);

        $sheets = new Sheets($client);

        $response = $sheets->spreadsheets_values->get(
            $spreadsheetId,
            sprintf('%s!A2:L', $sheetName)
        );

        $columns = [
            'id',
            'faculty',
            'name',
            'degree_level',
            'academic_committee_approved_at',
            'council_approved_at',
            'mhesi_acknowledged_at',
            'ocsc_status',
            'otepc_status',
            'note',
            'ocsc_file_id',
            'otepc_file_id',
        ];

        $rows = $response->getValues() ?? [];

        return array_map(static function (array $row) use ($columns): array {
            $curriculum = [];

            foreach ($columns as $index => $column) {
                $curriculum[$column] = $row[$index] ?? null;
            }

            return $curriculum;
        }, $rows);
    }
}
