@extends('layouts.admin')
@section('content')
@php
  $amt = fn (string $field) => old($field, $entry->exists && (float) $entry->{$field} != 0 ? $entry->{$field} + 0 : '');
  $slots = \App\Models\DailyEntry::timeSlots();
@endphp
<div class="bar" style="margin-bottom:10px">
  <h1 style="margin:0">Daily</h1>
  <span class="grow"></span>
  <a class="btn ghost sm" href="{{ route('admin.daily.register') }}">View Register →</a>
</div>

<form method="post" action="{{ route('admin.daily.store') }}" class="daily" id="dailyForm">
  @csrf
  <div class="panel">
    <div class="d-date">
      <div class="fld" style="margin:0">
        <label for="dDate">Date</label>
        <input type="date" id="dDate" name="date" value="{{ $date->toDateString() }}" max="{{ today()->toDateString() }}" required>
      </div>
      <div class="fld" style="margin:0">
        <label>Day</label>
        <div class="d-day" id="dDay">{{ $date->format('l') }}</div>
      </div>
    </div>
    <div class="hint" style="margin-top:8px">
      @if($entry->exists)<span class="tag available">Saved entry</span> Changing values and saving will update this day.
      @else<span class="tag unavailable">New entry</span> Pick another date to open or edit that day.
      @endif
    </div>
  </div>

  <div class="panel">
    <h2>Hajari</h2>
    <div class="d-staff">
      @foreach(\App\Models\DailyEntry::STAFF as $name)
        @php($att = old('attendance.'.$name, $entry->attendanceFor($name)))
        <div class="d-person">
          <label for="att{{ $loop->index }}">{{ $name }}</label>
          <select id="att{{ $loop->index }}" name="attendance[{{ $name }}]" data-att>
            <option value="">— Absent</option>
            @foreach(\App\Models\DailyEntry::ATTENDANCE as $k => $v)<option value="{{ $k }}" @selected($att === $k)>{{ $v }}</option>@endforeach
          </select>
        </div>
      @endforeach
    </div>
  </div>

  <div class="panel">
    <h2>Dukan time</h2>
    <div class="d-two">
      <div class="fld" style="margin:0"><label for="dOpen">Open time</label>
        <select id="dOpen" name="open_time">
          @foreach($slots as $k => $v)<option value="{{ $k }}" @selected(old('open_time', $entry->open_time ?? \App\Models\DailyEntry::DEFAULT_OPEN) === $k)>{{ $v }}</option>@endforeach
        </select></div>
      <div class="fld" style="margin:0"><label for="dClose">Close time</label>
        <select id="dClose" name="close_time">
          @foreach($slots as $k => $v)<option value="{{ $k }}" @selected(old('close_time', $entry->close_time ?? \App\Models\DailyEntry::DEFAULT_CLOSE) === $k)>{{ $v }}</option>@endforeach
        </select></div>
    </div>
  </div>

  <div class="panel" style="padding-bottom:6px">
    <h2>Hisab (₹)</h2>
    <table class="d-hisab">
      <thead><tr><th></th><th>Online</th><th>Offline</th></tr></thead>
      <tbody>
      @foreach(\App\Models\DailyEntry::AMOUNTS as $group => $label)
        <tr data-row>
          <th scope="row">{{ $label }}<small>Total ₹<span data-total>0</span></small></th>
          <td><input type="number" name="{{ $group }}_online" value="{{ $amt($group.'_online') }}" min="0" step="0.01" inputmode="decimal" placeholder="0" aria-label="{{ $label }} online"></td>
          <td><input type="number" name="{{ $group }}_offline" value="{{ $amt($group.'_offline') }}" min="0" step="0.01" inputmode="decimal" placeholder="0" aria-label="{{ $label }} offline"></td>
        </tr>
      @endforeach
        <tr>
          <th scope="row">Borrow (Udhar)</th>
          <td colspan="2"><input type="number" name="udhar" value="{{ $amt('udhar') }}" min="0" step="0.01" inputmode="decimal" placeholder="0" aria-label="Udhar"></td>
        </tr>
      </tbody>
    </table>
  </div>

  <div class="panel">
    <div class="fld" style="margin:0"><label for="dRemark">Remark</label>
      <textarea id="dRemark" name="remark" placeholder="Any note for the day…">{{ old('remark', $entry->remark) }}</textarea></div>
  </div>

  <div class="d-save">
    <button class="btn accent" type="submit">{{ $entry->exists ? 'Update Entry' : 'Save Entry' }}</button>
  </div>
</form>

@if($entry->exists)
  <form method="post" action="{{ route('admin.daily.destroy', $entry) }}" onsubmit="return confirm('Delete this day\'s entry permanently?')" style="margin-top:10px;text-align:right">
    @csrf @method('DELETE')
    <button class="btn sm ghost" type="submit" style="color:#dc2626">Delete this day's entry</button>
  </form>
@endif

<script>
(function(){
  var f=document.getElementById('dailyForm'),d=document.getElementById('dDate'),dirty=false;
  var days=['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
  f.addEventListener('input',function(e){if(e.target!==d)dirty=true;sum()});
  f.addEventListener('submit',function(){dirty=false});
  // Changing the date opens that day's entry (or a blank one).
  d.addEventListener('change',function(){
    if(!d.value)return;
    var p=d.value.split('-'),dt=new Date(+p[0],p[1]-1,+p[2]);
    document.getElementById('dDay').textContent=days[dt.getDay()];
    if(dirty&&!confirm('You have unsaved changes. Open '+d.value+' anyway?'))return;
    location.href="{{ route('admin.daily') }}?date="+d.value;
  });
  function fmt(n){return n.toLocaleString('en-IN',{maximumFractionDigits:2})}
  function sum(){
    f.querySelectorAll('[data-row]').forEach(function(r){
      var t=0;r.querySelectorAll('input').forEach(function(i){t+=parseFloat(i.value)||0});
      r.querySelector('[data-total]').textContent=fmt(t);
    });
  }
  sum();
})();
</script>
@endsection
