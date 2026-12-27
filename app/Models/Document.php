<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'title',
    'category',
    'document_date',
    'reference_no',
    'notes',
    'file_name',
    'drive_file_id',
    'drive_url',
    'mime_type',
    'file_size',
    'uploaded_by',
])]
class Document extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'file_size' => 'integer',
        ];
    }

    /**
     * Curricula associated with this document.
     */
    public function curricula(): BelongsToMany
    {
        return $this->belongsToMany(Curriculum::class)
            ->withPivot(['is_current', 'linked_by'])
            ->withTimestamps();
    }

    /**
     * User who uploaded this document.
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
