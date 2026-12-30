<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The client's own logos in the home page's Our Clientele. The four sample logos from the design are switched off, not
 * deleted; everything stays editable in admin > Brands & Clients.
 */
class AddClientLogos extends Migration
{
    const FOLDER = 'web_frontend/assets/images/home/clients/';
    const SAMPLES = ['client-microsoft.jpg', 'client-amazon.jpg', 'client-deloitte.jpg', 'client-accenture.jpg'];
    const LOGOS = [
        'DAMAC' => 'damac', 'Azizi' => 'azizi', 'Sobha Realty' => 'sobha-realty', 'Union Properties' => 'union-properties',
        'wasl' => 'wasl', 'Cisco' => 'cisco', 'Jabra' => 'jabra', 'CyberKnight' => 'cyberknight',
        'Visiontech Systems International' => 'visiontech', 'AVI-SPL' => 'avi-spl', 'NEC' => 'nec', 'GBM' => 'gbm',
        'Emirates Development Bank' => 'emirates-development-bank', 'Middle East Film & Comic Con' => 'middle-east-film-comic-con',
        'Logicom Solutions' => 'logicom-solutions', 'Ingram Micro' => 'ingram-micro', 'Lenovo' => 'lenovo', 'Albaik' => 'albaik',
        'Snibe Diagnostic' => 'snibe-diagnostic',
    ];

    public function up()
    {
        $this->setSamples(false);
        $ranking = 1;
        foreach (self::LOGOS as $name => $file) {
            DB::table('home_logos')->insert(['type' => 'client', 'name' => $name, 'logo' => self::FOLDER . $file . '.png', 'is_active' => true, 'ranking' => $ranking++, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down()
    {
        DB::table('home_logos')->where('type', 'client')->where('logo', 'like', self::FOLDER . '%')->delete();
        $this->setSamples(true);
    }

    private function setSamples(bool $active): void
    {
        $paths = array_map(fn ($file) => 'web_frontend/assets/images/home/' . $file, self::SAMPLES);
        DB::table('home_logos')->where('type', 'client')->whereIn('logo', $paths)->update(['is_active' => $active, 'updated_at' => now()]);
    }
}
