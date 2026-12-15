<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\ExhibitionCalendarItem;
use Illuminate\Http\Request;

/** Products > Exhibition Calendar: the yearly list of big exhibitions, by month, shown on /events. */
class ExhibitionCalendarController extends Controller
{
    private function rules()
    {
        return [
            'month' => 'required|integer|between:1,12',
            'name' => 'required|string|max:120',
            'tag' => 'nullable|string|max:60',
            'ranking' => 'nullable|integer|min:0|max:999',
        ];
    }

    public function index()
    {
        return view('backend.exhibition.calendar', [
            'items' => ExhibitionCalendarItem::ordered()->get()->groupBy('month'),
            'months' => ExhibitionCalendarItem::MONTHS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['tag'] = trim((string) ($data['tag'] ?? '')) ?: null;
        $data['ranking'] = $data['ranking'] ?? ((int) ExhibitionCalendarItem::where('month', $data['month'])->max('ranking') + 1);
        ExhibitionCalendarItem::create($data);

        return redirect()->route('exhibition-calendar.index')->with('success', $data['name'] . ' added to ' . ExhibitionCalendarItem::MONTHS[$data['month']] . '.');
    }

    public function update(Request $request, $id)
    {
        $item = ExhibitionCalendarItem::findOrFail($id);
        $data = $request->validate($this->rules());
        $data['tag'] = trim((string) ($data['tag'] ?? '')) ?: null;
        $data['ranking'] = $data['ranking'] ?? 0;
        $item->update($data);

        return redirect()->route('exhibition-calendar.index')->with('success', $item->name . ' saved.');
    }

    public function destroy($id)
    {
        $item = ExhibitionCalendarItem::findOrFail($id);
        $item->delete();

        return redirect()->route('exhibition-calendar.index')->with('success', $item->name . ' removed.');
    }
}
