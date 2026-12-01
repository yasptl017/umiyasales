@extends('layouts.admin')
@section('content')
@php
  $money = fn ($v) => (float) $v == 0 ? '–' : number_format((float) $v, fmod((float) $v, 1) ? 2 : 0);
  $a = $totals['amounts'];
  $staff = \App\Models\DailyEntry::STAFF;
  $groups = \App\Models\DailyEntry::AMOUNTS;
  $thisMonth = today()->startOfMonth();
  $lastMonth = today()->subMonthNoOverflow()->startOfMonth();
@endphp
<div class="bar" style="margin-bottom:10px">
  <h1 style="margin:0">Daily Register</h1>
  <span class="grow"></span>
  <a class="btn accent sm" href="{{ route('admin.daily') }}">+ Today's Entry</a>
  <button class="btn ghost sm no-print" type="button" onclick="window.print()">Print</button>
</div>

<form class="bar no-print d-filter" method="get">
  <div><label for="rFrom">From</label><input type="date" id="rFrom" name="from" value="{{ $from->toDateString() }}"></div>
  <div><label for="rTo">To</label><input type="date" id="rTo" name="to" value="{{ $to->toDateString() }}"></div>
  <button class="btn" type="submit">Show</button>
  <a class="btn ghost" href="{{ route('admin.daily.register', ['from' => $thisMonth->toDateString(), 'to' => $thisMonth->copy()->endOfMonth()->toDateString()]) }}">This month</a>
  <a class="btn ghost" href="{{ route('admin.daily.register', ['from' => $lastMonth->toDateString(), 'to' => $lastMonth->copy()->endOfMonth()->toDateString()]) }}">Last month</a>
</form>
<p class="hint" style="margin:-4px 0 14px">{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }} · {{ $entries->count() }} {{ \Illuminate\Support\Str::plural('day', $entries->count()) }} entered</p>

<div class="stats d-stats">
  @foreach($groups as $group => $label)
    <div class="stat"><div><small>Total {{ \Illuminate\Support\Str::before($label, ' (') }}</small><b>₹{{ number_format($a[$group], 0) }}</b><em>Online ₹{{ number_format($a[$group.'_online'], 0) }} · Offline ₹{{ number_format($a[$group.'_offline'], 0) }}</em></div></div>
  @endforeach
  <div class="stat"><div><small>Total Udhar</small><b>₹{{ number_format($a['udhar'], 0) }}</b></div></div>
  <div class="stat"><div><small>Sales − Purchase − Expense</small><b style="color:{{ $totals['net'] < 0 ? '#dc2626' : 'var(--green)' }}">{{ $totals['net'] < 0 ? '−' : '' }}₹{{ number_format(abs($totals['net']), 0) }}</b><em>Udhar not included</em></div></div>
</div>

<div class="panel">
  <h2>Hajari summary</h2>
  <div class="d-hsum">
    @foreach($totals['staff'] as $name => $s)
      <div><b>{{ $name }}</b><span>{{ rtrim(rtrim(number_format($s['days'], 1), '0'), '.') }} days</span><small>{{ $s['full'] }} full · {{ $s['half'] }} half</small></div>
    @endforeach
  </div>
</div>

<div class="panel d-reg-wrap">
  <table class="d-reg">
    <thead>
      <tr>
        <th rowspan="2" class="d-stick">Date</th>
        <th rowspan="2">Day</th>
        <th colspan="{{ count($staff) }}" class="d-grp">Hajari</th>
        <th colspan="2" class="d-grp">Dukan time</th>
        @foreach($groups as $label)<th colspan="3" class="d-grp">{{ $label }}</th>@endforeach
        <th rowspan="2" class="num">Udhar</th>
        <th rowspan="2">Remark</th>
        <th rowspan="2" class="no-print"></th>
      </tr>
      <tr>
        @foreach($staff as $name)<th class="c">{{ $name }}</th>@endforeach
        <th>Open</th><th>Close</th>
        @foreach($groups as $label)<th class="num">Online</th><th class="num">Offline</th><th class="num">Total</th>@endforeach
      </tr>
    </thead>
    <tbody>
    @forelse($entries as $e)
      <tr>
        <td class="d-stick"><b>{{ $e->date->format('d-m-Y') }}</b></td>
        <td>{{ $e->date->format('D') }}</td>
        @foreach($staff as $name)
          @php($att = $e->attendanceFor($name))
          <td class="c"><span class="d-att {{ $att }}">{{ $att === 'full' ? 'F' : ($att === 'half' ? 'H' : '–') }}</span></td>
        @endforeach
        <td>{{ \App\Models\DailyEntry::formatTime($e->open_time) }}</td>
        <td>{{ \App\Models\DailyEntry::formatTime($e->close_time) }}</td>
        @foreach($groups as $group => $label)
          <td class="num">{{ $money($e->{$group.'_online'}) }}</td>
          <td class="num">{{ $money($e->{$group.'_offline'}) }}</td>
          <td class="num"><b>{{ $money($e->total($group)) }}</b></td>
        @endforeach
        <td class="num">{{ $money($e->udhar) }}</td>
        <td class="d-remark">{{ $e->remark }}</td>
        <td class="no-print"><a class="btn sm ghost" href="{{ route('admin.daily', ['date' => $e->date->toDateString()]) }}">Edit</a></td>
      </tr>
    @empty
      <tr><td colspan="{{ 2 + count($staff) + 2 + 3 * count($groups) + 3 }}" style="text-align:center;color:var(--muted);padding:30px">No entries for these dates.</td></tr>
    @endforelse
    </tbody>
    @if($entries->isNotEmpty())
    <tfoot>
      <tr>
        <td class="d-stick">Total</td>
        <td></td>
        @foreach($totals['staff'] as $s)<td class="c" title="{{ $s['full'] }} full, {{ $s['half'] }} half">{{ rtrim(rtrim(number_format($s['days'], 1), '0'), '.') }}</td>@endforeach
        <td></td><td></td>
        @foreach($groups as $group => $label)
          <td class="num">{{ $money($a[$group.'_online']) }}</td>
          <td class="num">{{ $money($a[$group.'_offline']) }}</td>
          <td class="num">{{ $money($a[$group]) }}</td>
        @endforeach
        <td class="num">{{ $money($a['udhar']) }}</td>
        <td></td>
        <td class="no-print"></td>
      </tr>
    </tfoot>
    @endif
  </table>
</div>
<p class="hint">Hajari: F = full day, H = half day. Total days count a half day as ½.</p>
@endsection
