<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One exhibition in the yearly calendar on /events (month only, no fixed dates). */
class ExhibitionCalendarItem extends Model
{
    protected $table = 'exhibition_calendar';
    protected $fillable = ['month', 'name', 'tag', 'ranking'];
    protected $casts = ['month' => 'integer', 'ranking' => 'integer'];

    public const MONTHS = [1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June',
        7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'];

    public function scopeOrdered($query)
    {
        return $query->orderBy('month')->orderBy('ranking')->orderBy('name');
    }
}
