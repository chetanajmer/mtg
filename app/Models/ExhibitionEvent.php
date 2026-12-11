<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

// Exhibitions and events the company takes part in (admin: Product > Exhibition Events).
// Shown on the public Exhibition Events page (/events) and, from a month before they start, in a pop-up on the site.
class ExhibitionEvent extends Model
{
    use HasFactory;

    // How many days before an event starts the site's pop-up begins to announce it
    const ANNOUNCE_DAYS = 30;

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // Events still to come or happening today
    public function scopeCurrent($query)
    {
        $today = Carbon::today()->toDateString();

        return $query->where(function ($q) use ($today) {
            $q->where('end_date', '>=', $today)
              ->orWhere(function ($q) use ($today) {
                  $q->whereNull('end_date')->where('start_date', '>=', $today);
              });
        });
    }

    // Events for the pop-up: on now, or starting within the next month
    public function scopeToAnnounce($query)
    {
        return $query->current()->whereNotNull('start_date')
            ->where('start_date', '<=', Carbon::today()->addDays(self::ANNOUNCE_DAYS)->toDateString());
    }

    public function imageUrl()
    {
        $file = basename((string) $this->image);

        return $file !== '' && is_file(public_path('uploads/exhibition_events/' . $file))
            ? asset('uploads/exhibition_events/' . rawurlencode($file))
            : null;
    }

    // 'live' (on today), 'upcoming' or 'past'
    public function status()
    {
        $today = Carbon::today();
        $end = $this->end_date ?: $this->start_date;
        if ($end && $end->lt($today)) {
            return 'past';
        }
        if ($this->start_date && $this->start_date->gt($today)) {
            return 'upcoming';
        }

        return 'live';
    }

    public function daysToStart()
    {
        return $this->start_date ? (int) Carbon::today()->diffInDays($this->start_date, false) : null;
    }

    // "12 – 16 Jan 2027", "28 Dec 2026 – 2 Jan 2027" or "12 Jan 2027"
    public function dateRange()
    {
        $start = $this->start_date;
        $end = $this->end_date;
        if (!$start) {
            return $end ? $end->format('j M Y') : '';
        }
        if (!$end || $end->isSameDay($start)) {
            return $start->format('j M Y');
        }
        if ($start->format('Y-m') === $end->format('Y-m')) {
            return $start->format('j') . ' – ' . $end->format('j M Y');
        }
        if ($start->year === $end->year) {
            return $start->format('j M') . ' – ' . $end->format('j M Y');
        }

        return $start->format('j M Y') . ' – ' . $end->format('j M Y');
    }

    // Short line for the badge: "On now", "Starts tomorrow", "Starts in 12 days", "Ended"
    public function whenLabel()
    {
        switch ($this->status()) {
            case 'past':
                return 'Ended';
            case 'live':
                return 'On now';
        }
        $days = $this->daysToStart();

        return $days === 1 ? 'Starts tomorrow' : 'Starts in ' . $days . ' days';
    }
}
