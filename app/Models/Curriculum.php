<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'source_id',
    'source_row',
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
    'original_data',
])]
class Curriculum extends Model
{
    protected function casts(): array
    {
        return [
            'source_row' => 'integer',
            'original_data' => 'array',
        ];
    }

    /**
     * Documents associated with this curriculum.
     */
    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(Document::class)
            ->withPivot(['is_current', 'linked_by'])
            ->withTimestamps();
    }
}
