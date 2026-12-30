<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The company's Instagram page (owner, 30 Dec); it was only instagram.com before. Read by the site footer and
// the email footer (general_settings); footer_settings is the admin's footer form. See 2026_12_23_000002_set_social_links.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['general_settings', 'footer_settings'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'instagram')) {
                DB::table($table)->where('id', 1)->update(['instagram' => 'https://www.instagram.com/morethangiftz']);
            }
        }
    }

    public function down(): void
    {
        // The link stays
    }
};
