<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddQuoteDetailsToCartAndEnquiries extends Migration
{
    /**
     * The quotation-style cart: each line can have a colour, a printing technique and a sample request,
     * and the quote carries the customer's company / event / delivery details and an optional logo file.
     */
    public function up()
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->string('color', 100)->nullable();
            $table->string('printing_technique', 191)->nullable();
            $table->boolean('sample_requested')->default(false);
        });

        Schema::table('cartorders', function (Blueprint $table) {
            $table->string('printing_technique', 191)->nullable();
            $table->boolean('sample_requested')->default(false);
        });

        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('address', 255)->nullable();
            $table->string('country_city', 191)->nullable();
            $table->string('vat_no', 100)->nullable();
            $table->string('event_name', 191)->nullable();
            $table->date('event_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('attn', 191)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('logo_name', 191)->nullable();
        });
    }

    public function down()
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropColumn(['color', 'printing_technique', 'sample_requested']);
        });
        Schema::table('cartorders', function (Blueprint $table) {
            $table->dropColumn(['printing_technique', 'sample_requested']);
        });
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropColumn(['address', 'country_city', 'vat_no', 'event_name', 'event_date', 'delivery_date', 'attn', 'logo_path', 'logo_name']);
        });
    }
}
