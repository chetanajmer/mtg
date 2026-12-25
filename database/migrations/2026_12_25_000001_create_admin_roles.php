<?php

use App\Services\AdminAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Roles & Permissions of the admin panel. Existing accounts get no role: they
// keep exactly the access of their old on/off columns until one is chosen.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admin_roles')) {
            Schema::create('admin_roles', function (Blueprint $table) {
                $table->id();
                $table->string('name', 60)->unique();
                $table->string('description', 190)->nullable();
                $table->json('permissions');
                $table->timestamps();
            });
            foreach (config('admin_permissions.default_roles') as $role) {
                DB::table('admin_roles')->insert([
                    'name' => $role['name'],
                    'description' => $role['description'],
                    'permissions' => json_encode(AdminAccess::expand($role['access'])),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        if (!Schema::hasColumn('admins', 'role_id')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->unsignedBigInteger('role_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('admins', 'role_id')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->dropColumn('role_id');
            });
        }
        Schema::dropIfExists('admin_roles');
    }
};
