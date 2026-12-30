<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An optional banner picture for phones on each category page; without one, phones show the desktop banner. */
return new class extends Migration
{
    public function up()
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('mobile_bannerimage', 255)->nullable()->after('bannerimage'); // file name in public/upload/category
        });
    }

    public function down()
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('mobile_bannerimage');
        });
    }
};
