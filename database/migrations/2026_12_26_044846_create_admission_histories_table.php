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
        if (Schema::hasTable('admission_histories')) {
            $existingIndexes = array_column(Schema::getIndexes('admission_histories'), 'name');

            Schema::table('admission_histories', function (Blueprint $table) use ($existingIndexes) {
                if (! in_array('admission_history_app_unique', $existingIndexes, true)) {
                    $table->unique('readmission_application_id', 'admission_history_app_unique');
                }

                if (! in_array('admission_history_student_term_unique', $existingIndexes, true)) {
                    $table->unique(
                        ['student_id', 'academic_session_id', 'semester_id'],
                        'admission_history_student_term_unique',
                    );
                }

                if (! in_array('admission_history_student_session_idx', $existingIndexes, true)) {
                    $table->index(
                        ['student_id', 'academic_session_id'],
                        'admission_history_student_session_idx',
                    );
                }
            });

            return;
        }

        Schema::create('admission_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->foreignId('admission_cycle_id')
                ->nullable()
                ->constrained()
                ->restrictOnDelete();
            $table->foreignId('readmission_application_id')
                ->nullable()
                ->unique()
                ->constrained()
                ->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 40);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique('readmission_application_id', 'admission_history_app_unique');
            $table->unique(
                ['student_id', 'academic_session_id', 'semester_id'],
                'admission_history_student_term_unique',
            );
            $table->index(['student_id', 'academic_session_id'], 'admission_history_student_session_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_histories');
    }
};
