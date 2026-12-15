<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Brands chosen in Add/Edit Product (names from the New Brand admin page, /newbrand), comma separated. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'new_brands')) {
            Schema::table('products', function (Blueprint $table) {
                $table->text('new_brands')->nullable()->after('materials'); // TEXT: the products table is at MySQL's row-size limit
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'new_brands')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('new_brands');
            });
        }
    }
};
