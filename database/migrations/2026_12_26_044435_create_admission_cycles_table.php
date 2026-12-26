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
        Schema::create('admission_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')
                ->constrained()
                ->restrictOnDelete();
            $table->foreignId('semester_id')
                ->constrained()
                ->restrictOnDelete();
            $table->dateTime('application_starts_at');
            $table->dateTime('application_ends_at');
            $table->boolean('allows_backlog')->default(true);
            $table->unsignedSmallInteger('maximum_missed_cycles')->nullable();
            $table->timestamps();

            $table->unique(['academic_session_id', 'semester_id']);
            $table->index(['application_starts_at', 'application_ends_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_cycles');
    }
};
