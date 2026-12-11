<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An optional picture for phones on each page banner; without one, phones show the wide banner. */
return new class extends Migration
{
    public function up()
    {
        Schema::table('page_banners', function (Blueprint $table) {
            $table->string('mobile_image', 255)->nullable()->after('image'); // path under public/
        });
    }

    public function down()
    {
        Schema::table('page_banners', function (Blueprint $table) {
            $table->dropColumn('mobile_image');
        });
    }
};
