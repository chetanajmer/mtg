<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Materials chosen in Add/Edit Product (names from the category Materials filter), comma separated. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'materials')) {
            Schema::table('products', function (Blueprint $table) {
                $table->text('materials')->nullable()->after('branding_options'); // TEXT: the products table is at MySQL's row-size limit
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'materials')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('materials');
            });
        }
    }
};
