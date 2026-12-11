<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_roles')) {
            Schema::create('user_roles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role_name', 50);
                $table->timestamps();
                $table->unique(['user_id', 'role_name']);
                $table->index('role_name');
            });

            // Backfill: every existing user keeps its single legacy role.
            if (Schema::hasTable('users')) {
                $now = now();
                DB::table('users')->select(['id', 'role'])->orderBy('id')->chunkById(500, function ($users) use ($now) {
                    foreach ($users as $user) {
                        if (!empty($user->role)) {
                            DB::table('user_roles')->insertOrIgnore([
                                'user_id' => $user->id,
                                'role_name' => $user->role,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        }
                    }
                }, 'id');
            }
        }

        if (Schema::hasTable('roles') && !Schema::hasColumn('roles', 'parent_role_name')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->string('parent_role_name', 50)->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_roles');

        if (Schema::hasTable('roles') && Schema::hasColumn('roles', 'parent_role_name')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropColumn('parent_role_name');
            });
        }
    }
};
