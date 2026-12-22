<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The default Tier Pricing list (admin > Tier Pricing) had margins that rose with quantity
 * (15 / 18 / 20 / 25 %), so every new product was filled in with tiers that could not be saved
 * ("the price goes up at 101 pcs"). Reverse them to 25 / 20 / 18 / 15 %, so a larger order is
 * cheaper per piece. Only changes the list if it is still exactly the old one; a list the admin
 * has already edited is left alone. Product tiers already saved are not touched.
 */
return new class extends Migration
{
    private const OLD = [[51, 100, 15], [101, 250, 18], [251, 500, 20], [501, 1000, 25]];
    private const NEW = [[51, 100, 25], [101, 250, 20], [251, 500, 18], [501, 1000, 15]];

    public function up()
    {
        $this->swap(self::OLD, self::NEW);
    }

    public function down()
    {
        $this->swap(self::NEW, self::OLD);
    }

    private function swap(array $from, array $to)
    {
        $rows = DB::table('tier_pricing')->orderBy('min_qty')->get();
        if ($rows->count() !== count($from)) {
            return;
        }
        foreach ($rows->values() as $i => $row) {
            if ((int) $row->min_qty !== $from[$i][0] || (int) $row->max_qty !== $from[$i][1] || (float) $row->percentage !== (float) $from[$i][2]) {
                return;
            }
        }
        DB::transaction(function () use ($rows, $to) {
            foreach ($rows->values() as $i => $row) {
                DB::table('tier_pricing')->where('id', $row->id)->update(['percentage' => $to[$i][2], 'updated_at' => now()]);
            }
        });
    }
};
