<?php

namespace App\Models;

use Database\Factories\DailyEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyEntry extends Model
{
    /** @use HasFactory<DailyEntryFactory> */
    use HasFactory;

    /** Staff shown in the hajari (attendance) section. */
    public const STAFF = ['Dhruvam', 'Het', 'Yagnesh', 'Mitesh', 'Naresh', 'Brijesh'];

    public const ATTENDANCE = ['full' => 'Full day', 'half' => 'Half day'];

    /** Money columns, grouped the way the form and register show them. */
    public const AMOUNTS = [
        'sales' => 'Sales (Vechan)',
        'purchase' => 'Purchase (Kharidi)',
        'expense' => 'Expense (Kharcho / Bhadu / Anya)',
    ];

    public const DEFAULT_OPEN = '09:00';

    public const DEFAULT_CLOSE = '18:00';

    protected $fillable = [
        'date', 'attendance', 'open_time', 'close_time',
        'sales_online', 'sales_offline', 'purchase_online', 'purchase_offline',
        'expense_online', 'expense_offline', 'udhar', 'remark',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'attendance' => 'array',
            'sales_online' => 'float',
            'sales_offline' => 'float',
            'purchase_online' => 'float',
            'purchase_offline' => 'float',
            'expense_online' => 'float',
            'expense_offline' => 'float',
            'udhar' => 'float',
        ];
    }

    /**
     * Shop time slots every 30 minutes, from 6:00 AM to 11:30 PM.
     *
     * @return array<string, string> "HH:MM" => "h:mm AM"
     */
    public static function timeSlots(): array
    {
        $slots = [];
        for ($minutes = 6 * 60; $minutes < 24 * 60; $minutes += 30) {
            $value = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
            $slots[$value] = self::formatTime($value);
        }

        return $slots;
    }

    public static function formatTime(?string $time): string
    {
        return $time ? date('g:i A', strtotime($time)) : '';
    }

    public function attendanceFor(string $name): ?string
    {
        return $this->attendance[$name] ?? null;
    }

    public function total(string $group): float
    {
        return (float) $this->{$group.'_online'} + (float) $this->{$group.'_offline'};
    }
}
