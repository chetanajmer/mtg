<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The three offer texts leave the header's black bar. They stay in admin > Header Top Bar, switched off. */
class HideHeaderOffers extends Migration
{
    const OFFERS = ['50% PRICE DROP', 'Extra 20% OFF', 'MTGPROMO20'];

    public function up()
    {
        $this->setActive(false);
    }

    public function down()
    {
        $this->setActive(true);
    }

    private function setActive(bool $active): void
    {
        DB::table('header_topbar_items')->where('type', 'offer')->whereIn('text', self::OFFERS)
            ->update(['is_active' => $active, 'updated_at' => now()]);
    }
}
