<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Category product sections on the home page (admin: Categories list, "Home Section" switch; at most 3 on)
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('categories', 'home_section')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->string('home_section', 10)->default('offline')->after('featured');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('categories', 'home_section')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropColumn('home_section');
            });
        }
    }
};
