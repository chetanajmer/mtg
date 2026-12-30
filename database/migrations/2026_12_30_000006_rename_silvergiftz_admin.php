<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The admin account named "silvergiftz" becomes "MoreThanGiftz Team", also on the order timelines and invoices it is
 * already on. Its login (email and password) stays the same.
 */
class RenameSilvergiftzAdmin extends Migration
{
    const PLACES = ['admins' => 'name', 'order_events' => 'actor_name', 'order_invoices' => 'issued_by'];

    public function up()
    {
        $this->rename('silvergiftz', 'MoreThanGiftz Team');
    }

    public function down()
    {
        $this->rename('MoreThanGiftz Team', 'silvergiftz');
    }

    private function rename($from, $to): void
    {
        foreach (self::PLACES as $table => $column) {
            DB::table($table)->where($column, $from)->update([$column => $to]);
        }
    }
}
