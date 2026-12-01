<?php

use App\Models\DailyEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('requires login for the daily pages', function () {
    auth()->logout();

    $this->get(route('admin.daily'))->assertRedirect(route('login'));
    $this->get(route('admin.daily.register'))->assertRedirect(route('login'));
});

it('opens today with the default shop timings', function () {
    $this->get(route('admin.daily'))
        ->assertOk()
        ->assertSee(today()->toDateString())
        ->assertSee(today()->format('l'))
        ->assertSee('<option value="09:00" selected>', false)
        ->assertSee('<option value="18:00" selected>', false);
});

it('saves a daily entry', function () {
    $this->post(route('admin.daily.store'), [
        'date' => '2026-11-20',
        'attendance' => ['Dhruvam' => 'full', 'Het' => 'half', 'Mitesh' => '', 'Stranger' => 'full'],
        'open_time' => '09:30',
        'close_time' => '19:00',
        'sales_online' => '1500',
        'sales_offline' => '2500.50',
        'purchase_offline' => '800',
        'expense_offline' => '120',
        'udhar' => '300',
        'remark' => 'Rent paid',
    ])->assertRedirect(route('admin.daily', ['date' => '2026-11-20']));

    $entry = DailyEntry::sole();
    expect($entry->date->toDateString())->toBe('2026-11-20')
        ->and($entry->attendance)->toBe(['Dhruvam' => 'full', 'Het' => 'half'])
        ->and($entry->open_time)->toBe('09:30')
        ->and($entry->total('sales'))->toBe(4000.5)
        ->and($entry->purchase_online)->toBe(0.0)
        ->and($entry->udhar)->toBe(300.0)
        ->and($entry->remark)->toBe('Rent paid');
});

it('updates the existing entry when the same date is saved again', function () {
    DailyEntry::factory()->create(['date' => '2026-11-20', 'sales_online' => 100]);

    $this->post(route('admin.daily.store'), ['date' => '2026-11-20', 'sales_online' => '900']);

    expect(DailyEntry::count())->toBe(1)
        ->and(DailyEntry::sole()->sales_online)->toBe(900.0);
});

it('rejects invalid attendance, times and negative amounts', function () {
    $this->post(route('admin.daily.store'), [
        'date' => '2026-11-20',
        'attendance' => ['Het' => 'quarter'],
        'open_time' => '09:15',
        'sales_online' => '-5',
    ])->assertSessionHasErrors(['attendance.Het', 'open_time', 'sales_online']);

    expect(DailyEntry::count())->toBe(0);
});

it('shows entries in the date range with totals', function () {
    DailyEntry::factory()->create([
        'date' => '2026-11-01', 'attendance' => ['Naresh' => 'full'],
        'sales_online' => 1000, 'sales_offline' => 500, 'purchase_online' => 0, 'purchase_offline' => 200,
        'expense_online' => 0, 'expense_offline' => 50, 'udhar' => 100,
    ]);
    DailyEntry::factory()->create([
        'date' => '2026-11-02', 'attendance' => ['Naresh' => 'half'],
        'sales_online' => 2000, 'sales_offline' => 0, 'purchase_online' => 300, 'purchase_offline' => 0,
        'expense_online' => 0, 'expense_offline' => 0, 'udhar' => 0,
    ]);
    DailyEntry::factory()->create(['date' => '2026-10-15', 'sales_online' => 99999]);

    $response = $this->get(route('admin.daily.register', ['from' => '2026-11-01', 'to' => '2026-11-30']))
        ->assertOk()
        ->assertSee('01-11-2026')
        ->assertSee('02-11-2026')
        ->assertDontSee('15-10-2026');

    $totals = $response->viewData('totals');
    expect($totals['amounts']['sales'])->toBe(3500.0)
        ->and($totals['amounts']['purchase'])->toBe(500.0)
        ->and($totals['amounts']['expense'])->toBe(50.0)
        ->and($totals['amounts']['udhar'])->toBe(100.0)
        ->and($totals['net'])->toBe(2950.0)
        ->and($totals['staff']['Naresh'])->toBe(['full' => 1, 'half' => 1, 'days' => 1.5]);
});

it('deletes an entry', function () {
    $entry = DailyEntry::factory()->create();

    $this->delete(route('admin.daily.destroy', $entry))->assertRedirect();

    expect(DailyEntry::count())->toBe(0);
});
