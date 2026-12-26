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
        if (Schema::hasTable('application_status_logs')) {
            $existingIndexes = array_column(Schema::getIndexes('application_status_logs'), 'name');

            if (! in_array('application_status_logs_app_created_idx', $existingIndexes, true)) {
                Schema::table('application_status_logs', function (Blueprint $table) {
                    $table->index(
                        ['readmission_application_id', 'created_at'],
                        'application_status_logs_app_created_idx',
                    );
                });
            }

            return;
        }

        Schema::create('application_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('readmission_application_id')
                ->constrained()
                ->restrictOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['readmission_application_id', 'created_at'],
                'application_status_logs_app_created_idx',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_status_logs');
    }
};
