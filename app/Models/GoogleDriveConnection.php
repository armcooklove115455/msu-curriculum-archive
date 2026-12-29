<?php

namespace App\Models;

use Database\Factories\GoogleDriveConnectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'connection_key',
    'google_account_id',
    'account_email',
    'refresh_token',
    'scopes',
    'selected_folder_id',
    'selected_folder_name',
    'connected_by',
    'connected_at',
    'last_verified_at',
])]
#[Hidden(['refresh_token'])]
class GoogleDriveConnection extends Model
{
    /** @use HasFactory<GoogleDriveConnectionFactory> */
    use HasFactory;

    public const CONNECTION_KEY_PRIMARY = 'primary';

    protected function casts(): array
    {
        return [
            'refresh_token' => 'encrypted',
            'scopes' => 'array',
            'connected_at' => 'datetime',
            'last_verified_at' => 'datetime',
        ];
    }

    /**
     * User who connected the central Google Drive account.
     */
    public function connectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_by');
    }
}
