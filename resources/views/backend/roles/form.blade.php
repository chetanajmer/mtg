@extends('layouts.app')

@section('content')
@php
  $ticked = old('permissions', $errors->any() ? [] : ($role->permissions ?: []));
@endphp
<style>
  .rl .rl-note { color: #6b7280; font-size: 13px; }
  .rl .rl-black { background: #1d2430; border-color: #1d2430; color: #fff; }
  .rl table { margin-bottom: 0; }
  .rl .table-responsive > .table > tbody > tr > td { white-space: normal; }
  .rl .rl-group th { background: #f3f4f6; }
  .rl .rl-group th:first-child { font-size: 15px; }
  .rl th.rl-level, .rl td.rl-level { width: 110px; text-align: center; vertical-align: middle; }
  .rl td.rl-level label { display: block; margin: 0; padding: 6px 0; cursor: pointer; }
  .rl input[type=checkbox] { width: 18px; height: 18px; margin: 0; accent-color: #1d2430; cursor: pointer; }
  .rl .rl-quick { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
  .rl .rl-save { position: sticky; bottom: 0; z-index: 2; display: flex; gap: 8px; margin: 0 -20px -20px; padding: 14px 20px; background: #fff; border-top: 1px solid #e5e7eb; }
  @media (max-width: 600px) { .rl th.rl-level, .rl td.rl-level { width: 52px; padding-left: 4px; padding-right: 4px; font-size: 12px; white-space: normal !important; } }
</style>
<div class="content-page">
  <div class="content">
    <div class="container rl">
      <div class="row">
        <div class="col-sm-12">
          <h4 class="page-title">{{ $role->exists ? 'Edit role: ' . $role->name : 'Add role' }}</h4>
          <p class="rl-note">
            @if($role->exists && $role->admins_count) {{ $role->admins_count }} {{ $role->admins_count === 1 ? 'user has' : 'users have' }} this role. @endif
            Edit and Delete also turn on View. Users and Roles &amp; Permissions stay with the Super Admin.
          </p>
        </div>
      </div>

      <form method="POST" action="{{ $role->exists ? route('admin-roles.update', $role->id) : route('admin-roles.store') }}" class="card-box">
        @csrf
        @if($errors->any())
          <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        <div class="row">
          <div class="col-md-4 form-group">
            <label for="rl-name">Role name</label>
            <input type="text" id="rl-name" name="name" class="form-control" maxlength="60" required value="{{ old('name', $role->name) }}">
          </div>
          <div class="col-md-8 form-group">
            <label for="rl-description">Description</label>
            <input type="text" id="rl-description" name="description" class="form-control" maxlength="190" value="{{ old('description', $role->description) }}">
          </div>
        </div>

        <div class="rl-quick">
          <button type="button" class="btn btn-default btn-sm" data-set="view">View everything</button>
          <button type="button" class="btn btn-default btn-sm" data-set="all">Allow everything</button>
          <button type="button" class="btn btn-default btn-sm" data-set="none">Clear all</button>
        </div>

        <div class="table-responsive">
          <table class="table">
            @foreach($groups as $group => $sections)
              <thead>
                <tr class="rl-group">
                  <th scope="col">{{ $group }}</th>
                  @foreach($levels as $label)<th scope="col" class="rl-level">{{ $label }}</th>@endforeach
                </tr>
              </thead>
              <tbody>
                @foreach($sections as $key => $section)
                  <tr data-section="{{ $key }}" data-needs="{{ $section['needs'] ?? '' }}">
                    <td>{{ $section['label'] }}@if(!empty($section['hint']))<br><small class="text-muted">{{ $section['hint'] }}</small>@endif</td>
                    @foreach($levels as $level => $label)
                      <td class="rl-level">
                        @if(in_array($level, $available[$key], true))
                          <label><input type="checkbox" name="permissions[]" value="{{ $key }}.{{ $level }}" data-level="{{ $level }}" aria-label="{{ $section['label'] }}: {{ $label }}" @checked(in_array("$key.$level", $ticked, true))></label>
                        @else
                          <span class="text-muted" aria-hidden="true">–</span>
                        @endif
                      </td>
                    @endforeach
                  </tr>
                @endforeach
              </tbody>
            @endforeach
          </table>
        </div>

        <div class="rl-save">
          <button type="submit" class="btn rl-black">Save role</button>
          <a href="{{ route('admin-roles.index') }}" class="btn btn-default">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>

@push('custom-scripts')
<script>
(function () {
    var boxes = $('.rl input[data-level]');
    function box(section, level) { return $('tr[data-section="' + section + '"] input[data-level="' + level + '"]'); }
    boxes.on('change', function () {
        var row = $(this).closest('tr'), section = row.data('section'), level = $(this).data('level');
        if (this.checked) {
            box(section, 'view').prop('checked', true);
            if (row.data('needs')) { box(row.data('needs'), 'view').prop('checked', true); }
        } else if (level === 'view') {
            // Nothing can be edited or deleted in a section that cannot be opened
            row.find('input').prop('checked', false);
            $('tr[data-needs="' + section + '"] input').prop('checked', false);
        }
    });
    $('[data-set]').on('click', function () {
        var set = $(this).data('set');
        boxes.each(function () { this.checked = set === 'all' || (set === 'view' && $(this).data('level') === 'view'); });
    });
})();
</script>
@endpush
@endsection
