<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('candidat', 'cin_document_path')) {
            Schema::table('candidat', function (Blueprint $table) {
                $table->string('cin_document_path')->nullable()->after('cv_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('candidat', 'cin_document_path')) {
            Schema::table('candidat', function (Blueprint $table) {
                $table->dropColumn('cin_document_path');
            });
        }
    }
};
