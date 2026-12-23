<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Discount % the admin sets on a product, taken off that product's line in the cart,
// and the discount amount kept on each quote (enquiry) sent from the cart
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'discount_percent')) {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('discount_percent', 5, 2)->default(0);
            });
        }
        if (!Schema::hasColumn('enquiries', 'discount')) {
            Schema::table('enquiries', function (Blueprint $table) {
                $table->decimal('discount', 12, 2)->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'discount_percent')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('discount_percent');
            });
        }
        if (Schema::hasColumn('enquiries', 'discount')) {
            Schema::table('enquiries', function (Blueprint $table) {
                $table->dropColumn('discount');
            });
        }
    }
};
