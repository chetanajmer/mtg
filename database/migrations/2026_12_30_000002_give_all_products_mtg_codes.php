<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Every product code (products.modelno) is MTG plus a number, from MTG1053 (owner, 30 Dec). Products that already
// have such a code keep it; the others (SG…, DEMO-…, PV…, empty or used twice) get the next numbers in the order they
// were added. The code before is kept in old_modelno, which the search still finds. Past orders keep the code they
// were placed with; open carts show the new one. New products continue from here: Product::nextCode().
return new class extends Migration
{
    private const FIRST = 1053;

    public function up(): void
    {
        if (!Schema::hasColumn('products', 'old_modelno')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('old_modelno', 191)->nullable()->index();
            });
        }

        DB::transaction(function () {
            $highest = self::FIRST - 1;
            $kept = [];
            $change = [];
            foreach (DB::table('products')->orderBy('id')->get(['id', 'modelno']) as $product) {
                $code = trim((string) $product->modelno);
                if (preg_match('/^MTG(\d{1,9})$/', $code, $match) && (int) $match[1] >= self::FIRST && !isset($kept[$code])) {
                    $kept[$code] = true;
                    $highest = max($highest, (int) $match[1]);
                } else {
                    $change[] = $product;
                }
            }

            foreach ($change as $product) {
                $new = 'MTG' . ++$highest;
                DB::table('products')->where('id', $product->id)->update(['modelno' => $new, 'old_modelno' => $product->modelno]);
                if (Schema::hasTable('cart_items')) {
                    DB::table('cart_items')->where('product_id', $product->id)->update(['modelno' => $new]);
                }
            }

            DB::table('product_settings')->where('id', 1)->update(['startsfrom' => 'MTG']);
            DB::table('counters')->insert(['counterstartsfrom' => $highest]);
        });
    }

    public function down(): void
    {
        foreach (DB::table('products')->whereNotNull('old_modelno')->get(['id', 'old_modelno']) as $product) {
            DB::table('products')->where('id', $product->id)->update(['modelno' => $product->old_modelno]);
            DB::table('cart_items')->where('product_id', $product->id)->update(['modelno' => $product->old_modelno]);
        }
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('old_modelno');
        });
    }
};
