<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Supplies to:" in the header: the owner's list of countries, in the owner's order (22 Dec 2026).
 * Adds Egypt, Kenya, Rwanda and Turkey, and switches off any other country (the United States),
 * which stays in Setup > Supply Countries to switch back on.
 */
return new class extends Migration
{
    private $countries = [
        'eg' => 'Egypt',
        'ae' => 'United Arab Emirates',
        'sa' => 'Saudi Arabia',
        'om' => 'Oman',
        'kw' => 'Kuwait',
        'bh' => 'Bahrain',
        'qa' => 'Qatar',
        'in' => 'India',
        'ke' => 'Kenya',
        'rw' => 'Rwanda',
        'tr' => 'Turkey',
    ];

    private $added = ['eg', 'ke', 'rw', 'tr'];

    public function up()
    {
        $now = now();
        $ranking = 1;
        foreach ($this->countries as $code => $name) {
            $row = DB::table('supply_countries')->where('code', $code)->first();
            if ($row) {
                DB::table('supply_countries')->where('id', $row->id)->update(['is_active' => true, 'ranking' => $ranking, 'updated_at' => $now]);
            } else {
                DB::table('supply_countries')->insert(['code' => $code, 'name' => $name, 'is_active' => true, 'ranking' => $ranking, 'created_at' => $now, 'updated_at' => $now]);
            }
            $ranking++;
        }
        DB::table('supply_countries')->whereNotIn('code', array_keys($this->countries))->update(['is_active' => false, 'updated_at' => $now]);
    }

    public function down()
    {
        // Back to the first list: UAE, Saudi Arabia, Oman, Kuwait, Qatar, Bahrain, United States, India
        DB::table('supply_countries')->whereIn('code', $this->added)->delete();
        foreach (['ae', 'sa', 'om', 'kw', 'qa', 'bh', 'us', 'in'] as $i => $code) {
            DB::table('supply_countries')->where('code', $code)->update(['is_active' => true, 'ranking' => $i + 1]);
        }
    }
};
