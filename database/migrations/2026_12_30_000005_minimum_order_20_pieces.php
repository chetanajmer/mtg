<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Customers can order every product from 20 pieces. Each product's minimum from before is kept in old_min_order_quantity.
 * A higher minimum can still be set per product in the admin (Pricing tab).
 */
class MinimumOrder20Pieces extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('products', 'old_min_order_quantity')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('old_min_order_quantity', 250)->nullable();
            });
            DB::table('products')->update(['old_min_order_quantity' => DB::raw('min_order_quantity')]);
        }
        DB::table('products')->update(['min_order_quantity' => '20']);
    }

    public function down()
    {
        DB::table('products')->update(['min_order_quantity' => DB::raw('old_min_order_quantity')]);
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('old_min_order_quantity');
        });
    }
}
