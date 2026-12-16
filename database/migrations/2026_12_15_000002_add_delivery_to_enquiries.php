<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The emirate a quote is delivered to and its delivery charge (Dubai is free)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            if (!Schema::hasColumn('enquiries', 'delivery_emirate')) {
                $table->string('delivery_emirate', 50)->nullable()->after('country_city');
            }
            if (!Schema::hasColumn('enquiries', 'shipping')) {
                $table->decimal('shipping', 10, 2)->default(0)->after('subtotal');
            }
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropColumn(['delivery_emirate', 'shipping']);
        });
    }
};
