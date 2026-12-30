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
        Schema::create('curricula', function (Blueprint $table): void {
            $table->id();

            // Original source information
            $table->string('source_id', 100)->nullable()->index();
            $table->unsignedInteger('source_row')->nullable();

            // Curriculum information
            $table->string('faculty')->nullable();
            $table->string('name')->nullable();
            $table->string('degree_level', 100)->nullable();

            // Approval information
            $table->string('academic_committee_approved_at', 100)->nullable();
            $table->string('council_approved_at', 100)->nullable();
            $table->string('mhesi_acknowledged_at', 100)->nullable();

            // Accreditation information
            $table->string('ocsc_status', 100)->nullable();
            $table->string('otepc_status', 100)->nullable();

            // Additional information
            $table->text('note')->nullable();
            $table->string('ocsc_file_id')->nullable();
            $table->string('otepc_file_id')->nullable();

            // Preserve original source data
            $table->json('original_data')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('curricula');
    }
};