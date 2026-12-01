<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailyEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DailyController extends Controller
{
    /**
     * Daily entry form. Opens the saved entry when one exists for the chosen date (default today).
     */
    public function create(Request $request): View
    {
        $date = $this->parseDate($request->query('date')) ?? today();
        $entry = DailyEntry::whereDate('date', $date)->first()
            ?? new DailyEntry(['date' => $date, 'open_time' => DailyEntry::DEFAULT_OPEN, 'close_time' => DailyEntry::DEFAULT_CLOSE]);

        return view('admin.daily.form', ['entry' => $entry, 'date' => $date]);
    }

    /**
     * Save the entry for a date: one entry per day, so saving the same date again updates it.
     */
    public function store(Request $request): RedirectResponse
    {
        $slots = array_keys(DailyEntry::timeSlots());
        $money = 'nullable|numeric|min:0|max:99999999';

        $data = $request->validate([
            'date' => 'required|date',
            'attendance' => 'nullable|array',
            'attendance.*' => ['nullable', Rule::in(array_keys(DailyEntry::ATTENDANCE))],
            'open_time' => ['nullable', Rule::in($slots)],
            'close_time' => ['nullable', Rule::in($slots)],
            'sales_online' => $money,
            'sales_offline' => $money,
            'purchase_online' => $money,
            'purchase_offline' => $money,
            'expense_online' => $money,
            'expense_offline' => $money,
            'udhar' => $money,
            'remark' => 'nullable|string|max:2000',
        ]);

        $date = Carbon::parse($data['date'])->toDateString();
        $data['attendance'] = collect($data['attendance'] ?? [])
            ->only(DailyEntry::STAFF)
            ->filter()
            ->all();
        foreach (['sales_online', 'sales_offline', 'purchase_online', 'purchase_offline', 'expense_online', 'expense_offline', 'udhar'] as $field) {
            $data[$field] = (float) ($data[$field] ?? 0);
        }

        $entry = DailyEntry::whereDate('date', $date)->first() ?? new DailyEntry;
        $entry->fill(['date' => $date] + $data)->save();

        return redirect()->route('admin.daily', ['date' => $date])
            ->with('ok', 'Daily entry saved for '.Carbon::parse($date)->format('d M Y, l').'.');
    }

    /**
     * Register of all entries in a date range (default: this month) with totals.
     */
    public function register(Request $request): View
    {
        $from = $this->parseDate($request->query('from')) ?? today()->startOfMonth();
        $to = $this->parseDate($request->query('to')) ?? today()->endOfMonth();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        $entries = DailyEntry::whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->orderBy('date')
            ->get();

        return view('admin.daily.register', [
            'entries' => $entries,
            'from' => $from,
            'to' => $to,
            'totals' => $this->totals($entries),
        ]);
    }

    public function destroy(DailyEntry $daily): RedirectResponse
    {
        $daily->delete();

        return back()->with('ok', 'Entry for '.$daily->date->format('d M Y').' deleted.');
    }

    /**
     * @param  Collection<int, DailyEntry>  $entries
     * @return array{amounts: array<string, float>, staff: array<string, array{full: int, half: int, days: float}>, net: float}
     */
    private function totals(Collection $entries): array
    {
        $amounts = [];
        foreach (array_keys(DailyEntry::AMOUNTS) as $group) {
            $amounts[$group.'_online'] = (float) $entries->sum($group.'_online');
            $amounts[$group.'_offline'] = (float) $entries->sum($group.'_offline');
            $amounts[$group] = $amounts[$group.'_online'] + $amounts[$group.'_offline'];
        }
        $amounts['udhar'] = (float) $entries->sum('udhar');

        $staff = [];
        foreach (DailyEntry::STAFF as $name) {
            $full = $entries->filter(fn (DailyEntry $e) => $e->attendanceFor($name) === 'full')->count();
            $half = $entries->filter(fn (DailyEntry $e) => $e->attendanceFor($name) === 'half')->count();
            $staff[$name] = ['full' => $full, 'half' => $half, 'days' => $full + $half / 2];
        }

        return [
            'amounts' => $amounts,
            'staff' => $staff,
            'net' => $amounts['sales'] - $amounts['purchase'] - $amounts['expense'],
        ];
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
