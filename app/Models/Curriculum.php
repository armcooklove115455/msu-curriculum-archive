<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Curriculum extends Model
{
    //
    public function __construct(
        public ?int $id = null,
        public ?string $faculty = null,
        public ?string $name = null,
        public ?string $degree_level = null,
        public ?string $academic_committee_approved_at = null,
        public ?string $council_approved_at = null,
        public ?string $mhesi_acknowledged_at = null,
        public ?string $ocsc_status = null,
        public ?string $otepc_status = null,
        public ?string $note = null,
        public ?string $ocsc_file_id = null,
        public ?string $otepc_file_id = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id']) && is_numeric($data['id']) ? (int) $data['id'] : null,
            faculty: isset($data['faculty']) ? (string) $data['faculty'] : null,
            name: isset($data['name']) ? (string) $data['name'] : null,
            degree_level: isset($data['degree_level']) ? (string) $data['degree_level'] : null,
            academic_committee_approved_at: isset($data['academic_committee_approved_at']) ? (string) $data['academic_committee_approved_at'] : null,
            council_approved_at: isset($data['council_approved_at']) ? (string) $data['council_approved_at'] : null,
            mhesi_acknowledged_at: isset($data['mhesi_acknowledged_at']) ? (string) $data['mhesi_acknowledged_at'] : null,
            ocsc_status: isset($data['ocsc_status']) ? (string) $data['ocsc_status'] : null,
            otepc_status: isset($data['otepc_status']) ? (string) $data['otepc_status'] : null,
            note: isset($data['note']) ? (string) $data['note'] : null,
            ocsc_file_id: isset($data['ocsc_file_id']) ? (string) $data['ocsc_file_id'] : null,
            otepc_file_id: isset($data['otepc_file_id']) ? (string) $data['otepc_file_id'] : null,
        );
    }

    public function getOcscFileUrl(): ?string
    {
        if ($this->ocsc_file_id === null || $this->ocsc_file_id === '') {
            return null;
        }

        return $this->ocsc_file_id;
        // return "https://drive.google.com/file/d/{$this->ocsc_file_id}/view";
    }

    public function getOtepcFileUrl(): ?string
    {
        if ($this->otepc_file_id === null || $this->otepc_file_id === '') {
            return null;
        }

        return $this->otepc_file_id;
        // return "https://drive.google.com/file/d/{$this->otepc_file_id}/view";
    }
}
