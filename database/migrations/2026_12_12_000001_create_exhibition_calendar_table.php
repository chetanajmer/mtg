<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Yearly exhibition calendar (month + name + tag), shown on /events; admin: Products > Exhibition Calendar. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('exhibition_calendar')) {
            Schema::create('exhibition_calendar', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('month'); // 1 = January ... 12 = December
                $table->string('name', 120);
                $table->string('tag', 60)->nullable(); // industry, e.g. Technology
                $table->unsignedSmallInteger('ranking')->default(0);
                $table->timestamps();
            });

            // The client's list (Content Addition in Website, Addition No. 1)
            $list = [
                1 => [['Intersec', 'Security & Safety'], ['Gulfood', 'Food & Beverage']],
                2 => [['IFX Expo', 'Finance']],
                8 => [['DIHAD', 'Humanitarian Aid'], ['DUPHAT', 'Pharmaceutical']],
                9 => [['Middle East Energy', 'Energy'], ['IPS', null], ['Dubai Derma', 'Healthcare'], ['Crypto Expo', 'Crypto & Blockchain'],
                      ['Arabian Travel Market', 'Travel & Tourism'], ['Seamless', 'Payments & Retail'], ['The Forex Expo', 'Finance'], ['Gotech', 'Technology']],
                10 => [['Beautyworld', 'Beauty'], ['WETEX', 'Water, Energy & Environment']],
                11 => [['Gulf Food Manufacturing', 'Food & Beverage'], ['Big 5', 'Construction']],
                12 => [['GITEX', 'Technology']],
            ];
            $rows = [];
            foreach ($list as $month => $events) {
                foreach ($events as $i => [$name, $tag]) {
                    $rows[] = ['month' => $month, 'name' => $name, 'tag' => $tag, 'ranking' => $i + 1, 'created_at' => now(), 'updated_at' => now()];
                }
            }
            DB::table('exhibition_calendar')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibition_calendar');
    }
};
