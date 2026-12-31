<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

// Prepares every product photo for "Search with a picture". Searches do this for new photos by themselves, a few seconds at a time
Artisan::command('products:photo-index', function (\App\Services\ImageMatch $match) {
    $this->info('Reading the product photos...');
    $result = $match->index($match->productPhotos());
    $this->info($result['made'] . ' photos added, ' . count($result['photos']) . ' ready in total.');
})->purpose('Prepare the product photos for picture search');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
