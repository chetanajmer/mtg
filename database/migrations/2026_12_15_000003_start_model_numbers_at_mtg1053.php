<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// New products get model numbers MTG1053, MTG1054, ... (they were SG + a counter).
// The next number is the prefix in product_settings plus the latest counter + 1.
return new class extends Migration
{
    public function up(): void
    {
        $setting = DB::table('product_settings')->where('id', 1)->first();
        if (!$setting || $setting->startsfrom === 'MTG') {
            return; // already switched
        }

        DB::table('product_settings')->where('id', 1)->update(['startsfrom' => 'MTG']);
        DB::table('counters')->insert(['counterstartsfrom' => 1052]);
    }

    public function down(): void
    {
        // Model numbers already given out stay as they are
    }
};
