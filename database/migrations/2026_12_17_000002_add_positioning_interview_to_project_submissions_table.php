<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('project_submissions', 'positioning_interview_validated_at')) {
                $table->timestamp('positioning_interview_validated_at')->nullable()->after('last_activity');
            }
        });

        Schema::table('project_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('project_submissions', 'positioning_interview_validated_by')) {
                $table->foreignId('positioning_interview_validated_by')
                    ->nullable()
                    ->after('positioning_interview_validated_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });

        Schema::table('project_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('project_submissions', 'positioning_interview_notes')) {
                $table->text('positioning_interview_notes')->nullable()->after('positioning_interview_validated_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('project_submissions', function (Blueprint $table) {
            if (Schema::hasColumn('project_submissions', 'positioning_interview_validated_by')) {
                $table->dropConstrainedForeignId('positioning_interview_validated_by');
            }
        });

        Schema::table('project_submissions', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('project_submissions', 'positioning_interview_validated_at') ? 'positioning_interview_validated_at' : null,
                Schema::hasColumn('project_submissions', 'positioning_interview_notes') ? 'positioning_interview_notes' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
