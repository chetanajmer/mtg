<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductLikesTable extends Migration
{
    /**
     * Likes on products: one per customer (or per browser for visitors who aren't logged in).
     * products.likes_count keeps the total so lists can put the most liked first.
     */
    public function up()
    {
        Schema::create('product_likes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('product_id')->index();
            $table->string('liker', 80); // "user:<id>" or "guest:<random token>"
            $table->timestamp('created_at')->nullable();
            $table->unique(['product_id', 'liker']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('likes_count')->default(0)->index();
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('likes_count');
        });
        Schema::dropIfExists('product_likes');
    }
}
