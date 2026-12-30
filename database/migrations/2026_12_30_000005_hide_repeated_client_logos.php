<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Companies that were in Our Clientele twice: once uploaded in the admin, once from AddClientLogos. The uploaded one is
 * switched off, not deleted, and only while the other one is shown. Editable in admin > Brands & Clients.
 */
class HideRepeatedClientLogos extends Migration
{
    /** Uploaded logo's name => file of the same company from AddClientLogos */
    const REPEATED = [
        'Damac' => 'damac', 'Azizi' => 'azizi', 'Sobha' => 'sobha-realty', 'UP' => 'union-properties', 'Wasl' => 'wasl',
        'Cisco' => 'cisco', 'Jabra' => 'jabra', 'Cyberknight' => 'cyberknight', 'AVISPL' => 'avi-spl',
    ];

    public function up()
    {
        foreach (self::REPEATED as $name => $file) {
            $shown = DB::table('home_logos')->where('type', 'client')->where('is_active', true)
                ->where('logo', 'web_frontend/assets/images/home/clients/' . $file . '.png')->exists();
            if ($shown) {
                $this->uploaded($name)->update(['is_active' => false, 'updated_at' => now()]);
            }
        }
    }

    public function down()
    {
        foreach (array_keys(self::REPEATED) as $name) {
            $this->uploaded($name)->update(['is_active' => true, 'updated_at' => now()]);
        }
    }

    private function uploaded(string $name)
    {
        return DB::table('home_logos')->where('type', 'client')->where('name', $name)->where('logo', 'like', 'upload/home-logos/%');
    }
}
