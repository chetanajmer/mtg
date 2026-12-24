<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Discount % on each product of an order, set by staff on the Edit Order page
// (or copied from the product when the customer sends the quote)
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('cartorders', 'discount_percent')) {
            Schema::table('cartorders', function (Blueprint $table) {
                $table->decimal('discount_percent', 5, 2)->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cartorders', 'discount_percent')) {
            Schema::table('cartorders', function (Blueprint $table) {
                $table->dropColumn('discount_percent');
            });
        }
    }
};
