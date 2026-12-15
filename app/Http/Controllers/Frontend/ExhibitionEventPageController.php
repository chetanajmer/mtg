<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ExhibitionEvent;

// Public Exhibition Events page (/events): the events added in the admin (Product > Exhibition Events)
class ExhibitionEventPageController extends Controller
{
    public function index()
    {
        $events = ExhibitionEvent::whereNotNull('name')->where('name', '!=', '')->get();

        // On now and coming up: soonest first. Past: most recent first.
        $current = $events->filter(fn ($event) => $event->status() !== 'past')
            ->sortBy(fn ($event) => optional($event->start_date)->timestamp ?? PHP_INT_MAX)->values();
        $past = $events->filter(fn ($event) => $event->status() === 'past')
            ->sortByDesc(fn ($event) => optional($event->end_date ?: $event->start_date)->timestamp ?? 0)->values();

        // Yearly calendar by month (admin: Products > Exhibition Calendar), starting from this month
        $yearCalendar = \App\Models\ExhibitionCalendarItem::ordered()->get()->groupBy('month');
        $tags = \App\Models\ExhibitionCalendarItem::whereNotNull('tag')->where('tag', '!=', '')->orderBy('tag')->distinct()->pluck('tag');

        return view('web_frontend.exhibition-events', compact('current', 'past', 'yearCalendar', 'tags'));
    }
}
