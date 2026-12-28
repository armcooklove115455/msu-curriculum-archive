<?php

namespace App\Services;

class CurriculumValidationService
{
    /**
     * กฎ Regex สำหรับตรวจคำสะกดผิดและโครงสร้างภาษาไทยที่ผิดรูปแบบ
     *
     * @var list<array{
     *     pattern: string,
     *     replacement: string,
     *     correct_label: string,
     *     exclude?: list<string>
     * }>
     */
    private const TYPO_REGEX_RULES = [
        [
            'pattern' => '/(?<![A-Za-z])(d[o0]w[ln]{1,2}[oa]{1,2}n?d)(?![A-Za-z])/iu',
            'replacement' => 'Download',
            'correct_label' => 'Download',
            'exclude' => ['Download', 'download'],
        ],
        [
            'pattern' => '/(วิทยา|ศึกษา)สาสตร์/u',
            'replacement' => '$1ศาสตร์',
            'correct_label' => 'ศาสตร์',
        ],
        [
            'pattern' => '/ปรัชญาดุษ[ฏฐ]ีบัณฑิต/u',
            'replacement' => 'ปรัชญาดุษฎีบัณฑิต',
            'correct_label' => 'ปรัชญาดุษฎีบัณฑิต',
        ],
        [
            'pattern' => '/ปริญญาตรึ/u',
            'replacement' => 'ปริญญาตรี',
            'correct_label' => 'ปริญญาตรี',
        ],
        [
            'pattern' => '/มหาวิทยาลับ/u',
            'replacement' => 'มหาวิทยาลัย',
            'correct_label' => 'มหาวิทยาลัย',
        ],
        [
            'pattern' => '/เเ/u',
            'replacement' => 'แ',
            'correct_label' => 'แ (ไม่ใช่ เ ซ้อน 2 ตัว)',
        ],
        [
            'pattern' => '/([\x{0E48}-\x{0E4C}])[\x{0E48}-\x{0E4C}]+/u',
            'replacement' => '$1',
            'correct_label' => 'ลบวรรณยุกต์/ทัณฑฆาตที่ซ้อนกัน',
        ],
        [
            'pattern' => '/([\x{0E31}\x{0E34}-\x{0E3A}])[\x{0E31}\x{0E34}-\x{0E3A}]+/u',
            'replacement' => '$1',
            'correct_label' => 'ลบสระบน-ล่างที่ซ้อนกัน',
        ],
    ];

    /**
     * ชื่อคอลัมน์ภาษาไทยตามหัวตาราง
     *
     * @var array<string, string>
     */
    private const FIELD_LABELS = [
        'faculty' => 'คณะ/หน่วยงาน',
        'name' => 'หลักสูตร-สาขาวิชา',
        'degree_level' => 'ระดับปริญญา',
        'ocsc_status' => 'เอกสาร ก.พ.',
        'otepc_status' => 'เอกสาร ก.ค.ศ.',
        'note' => 'หมายเหตุ',
    ];

    public function validateAll(array $curricula): array
    {
        $issues = [];

        foreach ($curricula as $index => $row) {
            $rowNumber = $index + 1;
            $curriculumId = $row['id'] ?? null;
            $curriculumName = trim((string) ($row['name'] ?? 'ไม่ระบุชื่อหลักสูตร'));

            // 1. ตรวจคำสะกดผิด / ใช้คำผิด ในทุกฟิลด์ข้อความ
            foreach (['faculty', 'name', 'degree_level', 'ocsc_status', 'otepc_status', 'note'] as $field) {
                $value = (string) ($row[$field] ?? '');
                if ($value === '') {
                    continue;
                }

                foreach ($this->detectTypos($value) as $typoMatch) {
                    $issues[] = $this->makeIssue(
                        rowIndex: $index,
                        rowNumber: $rowNumber,
                        curriculumId: $curriculumId,
                        curriculumName: $curriculumName,
                        field: $field,
                        type: 'typo',
                        label: 'คำสะกดผิด / ใช้คำผิด',
                        currentValue: $value,
                        suggestedValue: $typoMatch['suggested'],
                        message: "พบคำผิดคือ \"   {$typoMatch['wrong']}   \" ",
                    );
                }
            }
        }

        return [
            'issues' => $issues,
            'summary' => [
                'total' => count($issues),
                'typo' => count(array_filter($issues, fn (array $i): bool => $i['type'] === 'typo')),
                'incomplete' => count(array_filter($issues, fn (array $i): bool => $i['type'] === 'incomplete')),
                'duplicate' => count(array_filter($issues, fn (array $i): bool => $i['type'] === 'duplicate')),
                'invalid_degree' => count(array_filter($issues, fn (array $i): bool => $i['type'] === 'invalid_degree')),
                'missing_url' => count(array_filter($issues, fn (array $i): bool => $i['type'] === 'missing_url')),
                'invalid_url' => count(array_filter($issues, fn (array $i): bool => $i['type'] === 'invalid_url')),
            ],
        ];
    }

    /**
     * ตรวจหาคำผิดจากกฎ Regex และช่องว่างซ้ำซ้อน
     *
     * @return list<array{wrong: string, correct: string, suggested: string}>
     */
    private function detectTypos(string $value): array
    {
        $matches = [];

        foreach (self::TYPO_REGEX_RULES as $rule) {
            if (preg_match_all($rule['pattern'], $value, $found) < 1) {
                continue;
            }

            $excludes = $rule['exclude'] ?? [];
            $wrongWords = array_values(array_unique(array_filter(
                $found[0],
                fn (string $word): bool => ! in_array($word, $excludes, true),
            )));

            if ($wrongWords === []) {
                continue;
            }

            $suggested = preg_replace($rule['pattern'], $rule['replacement'], $value);

            $matches[] = [
                'wrong' => implode(', ', $wrongWords),
                'correct' => $rule['correct_label'],
                'suggested' => $suggested ?? $value,
            ];
        }

        // ตรวจช่องว่างเกิน 2 ช่องขึ้นไป หรือมีช่องว่างหน้า/หลัง
        $normalized = preg_replace('/\s{2,}/u', ' ', trim($value));
        if ($normalized !== null && $normalized !== $value) {
            $matches[] = [
                'wrong' => 'ช่องว่างเกิน/ไม่เป็นระเบียบ',
                'correct' => 'จัดช่องว่างให้ถูกต้อง',
                'suggested' => $normalized,
            ];
        }

        return $matches;
    }

    // private function validateDocumentLink(
    //     array $row,
    //     int $rowIndex,
    //     int $rowNumber,
    //     mixed $curriculumId,
    //     string $curriculumName,
    //     string $statusField,
    //     string $urlField,
    //     array &$issues
    // ): void {
    //     $status = (string) ($row[$statusField] ?? '');
    //     $url = trim((string) ($row[$urlField] ?? ''));

    //     if ($status !== '' && preg_match('/down?loa?n?d/i', $status) === 1 && $url === '') {
    //         $issues[] = $this->makeIssue(
    //             rowIndex: $rowIndex,
    //             rowNumber: $rowNumber,
    //             curriculumId: $curriculumId,
    //             curriculumName: $curriculumName,
    //             field: $urlField,
    //             type: 'missing_url',
    //             label: 'มีข้อความ Download แต่ไม่มีลิงก์',
    //             currentValue: $url,
    //             suggestedValue: null,
    //             message: "ช่อง {$statusField} ระบุว่า \"{$status}\" แต่ไม่พบ URL ใน {$urlField}",
    //         );
    //     }

    //     if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL) === false) {
    //         $issues[] = $this->makeIssue(
    //             rowIndex: $rowIndex,
    //             rowNumber: $rowNumber,
    //             curriculumId: $curriculumId,
    //             curriculumName: $curriculumName,
    //             field: $urlField,
    //             type: 'invalid_url',
    //             label: 'URL ผิดรูปแบบ',
    //             currentValue: $url,
    //             suggestedValue: null,
    //             message: "ลิงก์ \"{$url}\" ไม่ใช่รูปแบบ URL ที่ถูกต้อง",
    //         );
    //     }
    // }

    private function makeIssue(
        int $rowIndex,
        int $rowNumber,
        mixed $curriculumId,
        string $curriculumName,
        string $field,
        string $type,
        string $label,
        string $currentValue,
        ?string $suggestedValue,
        string $message
    ): array {
        return [
            'row_index' => $rowIndex,
            'row_number' => $rowNumber,
            'curriculum_id' => $curriculumId,
            'curriculum_name' => $curriculumName,
            'field' => $field,
            'field_label' => self::FIELD_LABELS[$field] ?? $field,
            'type' => $type,
            'label' => $label,
            'current_value' => $currentValue,
            'suggested_value' => $suggestedValue,
            'message' => $message,
        ];
    }
}
