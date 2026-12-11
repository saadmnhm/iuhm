<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('role_permissions') || Schema::hasColumn('role_permissions', 'action')) {
            return;
        }

        // The old unique(role_name, module_key) prevents granular rows.
        Schema::table('role_permissions', function (Blueprint $table) {
            $table->dropUnique(['role_name', 'module_key']);
        });

        Schema::table('role_permissions', function (Blueprint $table) {
            // NULL category/action = legacy wildcard (all actions of the module), preserved as-is.
            $table->string('category', 100)->nullable()->after('module_key');
            $table->string('action', 30)->nullable()->after('category');
            $table->string('scope_type', 30)->nullable()->after('action');
            $table->string('scope_value', 150)->nullable()->after('scope_type');
            $table->index(['role_name', 'module_key', 'action'], 'role_perms_granular_idx');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('role_permissions') || !Schema::hasColumn('role_permissions', 'action')) {
            return;
        }

        Schema::table('role_permissions', function (Blueprint $table) {
            $table->dropIndex('role_perms_granular_idx');
            $table->dropColumn(['category', 'action', 'scope_type', 'scope_value']);
            $table->unique(['role_name', 'module_key']);
        });
    }
};
