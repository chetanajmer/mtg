<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The company's social pages (owner's list, 23 Dec): Facebook, YouTube and LinkedIn. The site footer and the
// email footer read them from general_settings; LinkedIn takes X (Twitter)'s place there.
// footer_settings (the admin's footer form) gets the same links so the form shows what the site shows.
return new class extends Migration
{
    private const LINKS = [
        'facebook' => 'https://www.facebook.com/morethangiftz/',
        'youtube' => 'https://www.youtube.com/@morethangiftz',
        'linkedin' => 'https://www.linkedin.com/company/morethangiftz/',
    ];

    public function up(): void
    {
        foreach (['general_settings', 'footer_settings'] as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            if (!Schema::hasColumn($table, 'linkedin')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->string('linkedin')->nullable();
                });
            }
            $values = array_filter(self::LINKS, function ($column) use ($table) {
                return Schema::hasColumn($table, $column);
            }, ARRAY_FILTER_USE_KEY);
            DB::table($table)->where('id', 1)->update($values);
        }
    }

    public function down(): void
    {
        // The links stay. Only general_settings' column is taken away: footer_settings already had one
        if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'linkedin')) {
            Schema::table('general_settings', function (Blueprint $t) {
                $t->dropColumn('linkedin');
            });
        }
    }
};
