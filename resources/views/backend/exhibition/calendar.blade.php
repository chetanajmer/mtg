@if(Session::has('role'))
@else
<script>
window.location.href = "{{url('/admin')}}";</script>
@endif
@extends('layouts.app')
@section('content')
<style>
  .ec-note { color: #6b7280; font-size: 12px; }
  .ec-month { margin-top: 18px; }
  .ec-month h5 { margin: 0 0 8px; font-weight: 700; color: #15171a; }
  .ec-month h5 span { color: #9a6b16; font-weight: 400; font-size: 12px; }
  .ec-row td { vertical-align: middle !important; }
</style>
            <div class="content-page">
                <div class="content">
                    <div class="container">
                        <div class="row">
                            <div class="col-sm-12">
                                <h4 class="page-title">Exhibition Calendar</h4>
                                <p class="ec-note">The yearly list of big exhibitions, by month, shown on the website's Exhibition Events page (/events) as a calendar with tags. When an exhibition's exact dates are known, also add it under <a href="{{ url('exhibition-events') }}">Exhibition Events</a> so it shows in the Upcoming list and the pop-up.</p>
                            </div>
                        </div>

                        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

                        <div class="card-box">
                            <h4 class="m-t-0 m-b-15">Add an exhibition</h4>
                            <form method="post" action="{{ route('exhibition-calendar.store') }}" class="row">
                                @csrf
                                <div class="col-sm-2">
                                    <label class="control-label" for="ecMonth">Month</label>
                                    <select id="ecMonth" name="month" class="form-control" required>
                                        @foreach($months as $m => $label)<option value="{{ $m }}" {{ (int) old('month') === $m ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-sm-4">
                                    <label class="control-label" for="ecName">Exhibition name</label>
                                    <input id="ecName" type="text" name="name" class="form-control" maxlength="120" required value="{{ old('name') }}" placeholder="e.g. GITEX">
                                </div>
                                <div class="col-sm-3">
                                    <label class="control-label" for="ecTag">Tag (optional)</label>
                                    <input id="ecTag" type="text" name="tag" class="form-control" maxlength="60" value="{{ old('tag') }}" placeholder="e.g. Technology">
                                </div>
                                <div class="col-sm-1">
                                    <label class="control-label" for="ecRank">Position</label>
                                    <input id="ecRank" type="number" name="ranking" class="form-control" min="0" max="999" value="{{ old('ranking') }}">
                                </div>
                                <div class="col-sm-2">
                                    <label class="control-label" style="display:block;">&nbsp;</label>
                                    <button type="submit" class="btn btn-info waves-effect waves-light">Add</button>
                                </div>
                            </form>
                        </div>

                        <div class="card-box">
                            <h4 class="m-t-0">Calendar</h4>
                            @foreach($months as $m => $label)
                                <div class="ec-month">
                                    <h5>{{ $label }} <span>({{ isset($items[$m]) ? $items[$m]->count() : 0 }})</span></h5>
                                    @if(isset($items[$m]))
                                        <div class="table-responsive">
                                            <table class="table table-bordered m-b-0">
                                                <thead><tr><th style="width:160px;">Month</th><th>Exhibition name</th><th style="width:240px;">Tag</th><th style="width:100px;">Position</th><th style="width:170px;">Action</th></tr></thead>
                                                <tbody>
                                                @foreach($items[$m] as $item)
                                                    @php $form = 'ecUpdate' . $item->id; @endphp
                                                    <tr class="ec-row">
                                                        <td><select form="{{ $form }}" name="month" class="form-control input-sm" aria-label="Month">@foreach($months as $mm => $ml)<option value="{{ $mm }}" {{ $item->month === $mm ? 'selected' : '' }}>{{ $ml }}</option>@endforeach</select></td>
                                                        <td><input form="{{ $form }}" type="text" name="name" class="form-control input-sm" maxlength="120" required value="{{ $item->name }}" aria-label="Exhibition name"></td>
                                                        <td><input form="{{ $form }}" type="text" name="tag" class="form-control input-sm" maxlength="60" value="{{ $item->tag }}" aria-label="Tag"></td>
                                                        <td><input form="{{ $form }}" type="number" name="ranking" class="form-control input-sm" min="0" max="999" value="{{ $item->ranking }}" aria-label="Position"></td>
                                                        <td>
                                                            <form id="{{ $form }}" method="post" action="{{ route('exhibition-calendar.update', $item->id) }}" style="display:inline;">@csrf<button type="submit" class="btn btn-success btn-sm">Save</button></form>
                                                            <form method="post" action="{{ route('exhibition-calendar.destroy', $item->id) }}" style="display:inline;" onsubmit="return confirm('Remove {{ addslashes($item->name) }} from the calendar?');">@csrf<button type="submit" class="btn btn-danger btn-sm">Remove</button></form>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <p class="ec-note">No exhibitions this month.</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
@endsection
