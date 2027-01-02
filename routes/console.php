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

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Checks the mail settings: one test email to the orders inbox and one to the contact inbox
Artisan::command('mail:check', function () {
    $this->line('Sending with ' . config('mail.default') . ' (' . config('mail.mailers.smtp.host') . ':' . config('mail.mailers.smtp.port') . ') from ' . config('mail.from.address'));
    $failed = false;
    foreach (['Orders inbox' => staff_email(), 'Contact inbox' => contact_staff_email()] as $name => $to) {
        try {
            \Illuminate\Support\Facades\Mail::raw('Test from the More Than Giftz website. If you can read this, this inbox gets the website emails.', function ($message) use ($to, $name) {
                $message->to($to)->subject('Website email test: ' . $name);
            });
            $this->info($name . ': sent to ' . $to);
        } catch (\Throwable $e) {
            $failed = true;
            $this->error($name . ' (' . $to . ') failed: ' . $e->getMessage());
        }
    }

    return $failed ? 1 : 0;
})->purpose('Send a test email to the orders and contact inboxes');
