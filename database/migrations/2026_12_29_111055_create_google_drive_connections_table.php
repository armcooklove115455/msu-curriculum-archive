
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_drive_connections', function (Blueprint $table): void {
            $table->id();

            // Identify the central Google Drive connection
            $table->string('connection_key', 50)
                ->default('primary')
                ->unique();

            // Connected Google account information
            $table->string('google_account_id');
            $table->string('account_email');

            // Encrypted OAuth refresh token
            $table->text('refresh_token');

            // OAuth permissions granted to the application
            $table->json('scopes')->nullable();

            // Selected Google Drive folder
            $table->string('selected_folder_id')->nullable();
            $table->string('selected_folder_name')->nullable();

            // User who connected the central Google account
            $table->foreignId('connected_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Connection verification timestamps
            $table->timestamp('connected_at');
            $table->timestamp('last_verified_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_drive_connections');
    }
};
