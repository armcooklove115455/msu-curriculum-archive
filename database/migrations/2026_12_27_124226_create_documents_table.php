<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table): void {
            $table->id();

            // Document information
            $table->string('title');
            $table->string('category', 50)->default('other');
            $table->date('document_date')->nullable();
            $table->string('reference_no')->nullable();
            $table->text('notes')->nullable();

            // File information
            $table->string('file_name')->nullable();
            $table->string('drive_file_id')->nullable()->unique();
            $table->text('drive_url')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();

            // User information
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
