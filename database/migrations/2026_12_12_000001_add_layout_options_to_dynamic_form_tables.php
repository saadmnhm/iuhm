<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dynamic_form_tables', function (Blueprint $table) {
            if (! Schema::hasColumn('dynamic_form_tables', 'row_header')) {
                $table->string('row_header')->nullable()->after('table_key');
            }
            if (! Schema::hasColumn('dynamic_form_tables', 'row_header_ar')) {
                $table->string('row_header_ar')->nullable()->after('row_header');
            }
            if (! Schema::hasColumn('dynamic_form_tables', 'total_label')) {
                $table->string('total_label')->nullable()->after('has_total_row');
            }
            if (! Schema::hasColumn('dynamic_form_tables', 'total_label_ar')) {
                $table->string('total_label_ar')->nullable()->after('total_label');
            }
        });

        Schema::table('dynamic_form_table_rows', function (Blueprint $table) {
            if (! Schema::hasColumn('dynamic_form_table_rows', 'is_heading')) {
                $table->boolean('is_heading')->default(false)->after('label_ar');
            }
            if (! Schema::hasColumn('dynamic_form_table_rows', 'indent')) {
                $table->unsignedTinyInteger('indent')->default(0)->after('is_heading');
            }
            if (! Schema::hasColumn('dynamic_form_table_rows', 'calculation')) {
                $table->json('calculation')->nullable()->after('indent');
            }
            if (! Schema::hasColumn('dynamic_form_table_rows', 'total_sign')) {
                $table->smallInteger('total_sign')->default(1)->after('calculation');
            }
        });
    }

    public function down(): void
    {
        Schema::table('dynamic_form_tables', function (Blueprint $table) {
            $table->dropColumn(['row_header', 'row_header_ar', 'total_label', 'total_label_ar']);
        });

        Schema::table('dynamic_form_table_rows', function (Blueprint $table) {
            $table->dropColumn(['is_heading', 'indent', 'calculation', 'total_sign']);
        });
    }
};
