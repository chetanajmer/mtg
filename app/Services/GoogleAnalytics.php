<?php

namespace App\Services;

use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\OrderBy;
use Spatie\Analytics\Period;

/**
 * GA4 reports for the admin dashboard and analytics pages, built on
 * spatie/laravel-analytics. Each method returns the same array shape the
 * old akki-io/laravel-google-analytics package returned, so the views did
 * not have to change. Wrap calls in ga_safe() so a missing credentials file
 * or API error does not break the page.
 */
class GoogleAnalytics
{
    /** [['date' => 'Ymd', 'totalUsers' => int], ...] oldest first */
    public static function getTotalUsersByDate(Period $period): array
    {
        $rows = Analytics::get($period, ['totalUsers'], ['date'], 1000, [OrderBy::dimension('date')]);

        return $rows->map(function ($row) {
            $date = $row['date'];
            return [
                'date' => $date instanceof \DateTimeInterface ? $date->format('Ymd') : (string) $date,
                'totalUsers' => (int) $row['totalUsers'],
            ];
        })->values()->all();
    }

    /** [['country' => string, 'totalUsers' => int], ...] most users first */
    public static function getTotalUsersByCountry(Period $period, int $count = 20): array
    {
        $rows = Analytics::get($period, ['totalUsers'], ['country'], $count, [OrderBy::metric('totalUsers', true)]);

        return $rows->map(function ($row) {
            return ['country' => (string) $row['country'], 'totalUsers' => (int) $row['totalUsers']];
        })->values()->all();
    }

    /** [0 => new visitors row, 1 => returning visitors row], each ['newVsReturning' => ..., 'totalUsers' => int] */
    public static function getTotalNewAndReturningUsers(Period $period): array
    {
        $rows = Analytics::get($period, ['totalUsers'], ['newVsReturning'], 10);
        $byType = $rows->keyBy('newVsReturning');

        return collect(['new', 'returning'])->map(function ($type) use ($byType) {
            return ['newVsReturning' => $type, 'totalUsers' => (int) ($byType[$type]['totalUsers'] ?? 0)];
        })->all();
    }

    /** [['fullPageUrl' => string, 'screenPageViews' => int], ...] most views first */
    public static function getMostViewsByPage(Period $period, int $count = 20): array
    {
        $rows = Analytics::get($period, ['screenPageViews'], ['fullPageUrl'], $count, [OrderBy::metric('screenPageViews', true)]);

        return $rows->map(function ($row) {
            return ['fullPageUrl' => (string) $row['fullPageUrl'], 'screenPageViews' => (int) $row['screenPageViews']];
        })->values()->all();
    }
}
