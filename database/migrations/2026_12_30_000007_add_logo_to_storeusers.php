<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The customer's company logo (path on the public disk), shown on top of the portal sidebar. Set in Account Settings. */
class AddLogoToStoreusers extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('storeusers', 'logo')) {
            Schema::table('storeusers', function (Blueprint $table) {
                $table->string('logo', 191)->nullable();
            });
        }
    }

    public function down()
    {
        Schema::table('storeusers', function (Blueprint $table) {
            $table->dropColumn('logo');
        });
    }
}
