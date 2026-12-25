@extends('layouts.app')

@section('content')
<style>
  .rl .rl-note { color: #6b7280; font-size: 13px; max-width: 760px; }
  .rl .table td { vertical-align: middle; }
  .rl .rl-tags { display: flex; flex-wrap: wrap; gap: 5px; max-width: 620px; }
  .rl .rl-tag { padding: 2px 9px; border-radius: 10px; font-size: 12px; background: #eef0f3; color: #15171a; }
  .rl .rl-actions { display: flex; gap: 6px; }
  .rl .rl-black { background: #1d2430; border-color: #1d2430; color: #fff; }
</style>
<div class="content-page">
  <div class="content">
    <div class="container rl">
      <div class="row">
        <div class="col-sm-12">
          <div class="pull-right m-t-15">
            <a href="{{ url('adminusers') }}" class="btn btn-default">Users</a>
            <a href="{{ route('admin-roles.create') }}" class="btn rl-black">Add role</a>
          </div>
          <h4 class="page-title">Roles &amp; Permissions</h4>
          <p class="rl-note">A role decides which sections a staff member can view, edit or delete. A change applies to everyone with that role as soon as they open the next page.</p>
        </div>
      </div>

      <div class="card-box">
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>Role</th><th>Sections</th><th>Users</th><th>Action</th></tr></thead>
            <tbody>
              <tr>
                <td><strong>Super Admin</strong><br><small class="text-muted">Built in, cannot be changed</small></td>
                <td>Everything, including Users and Roles &amp; Permissions</td>
                <td>{{ \App\Models\Admin::where('role', 'superadmin')->count() }}</td>
                <td></td>
              </tr>
              @foreach($roles as $role)
                @php
                  $level = [];
                  foreach ($role->permissions ?: [] as $permission) {
                      [$section, $l] = explode('.', $permission);
                      $rank = ['view' => 1, 'edit' => 2, 'delete' => 3][$l] ?? 0;
                      $level[$section] = max($level[$section] ?? 0, $rank);
                  }
                @endphp
                <tr>
                  <td><strong>{{ $role->name }}</strong><br><small class="text-muted">{{ $role->description }}</small></td>
                  <td>
                    <div class="rl-tags">
                      @foreach($sections as $key => $section)
                        @if(!empty($level[$key]))
                          <span class="rl-tag">{{ $section['label'] }}: {{ [1 => 'view', 2 => 'edit', 3 => 'edit, delete'][$level[$key]] }}</span>
                        @endif
                      @endforeach
                    </div>
                  </td>
                  <td>{{ $role->admins_count }}</td>
                  <td>
                    <div class="rl-actions">
                      <a href="{{ route('admin-roles.edit', $role->id) }}" class="btn btn-sm rl-black">Edit</a>
                      @unless($role->admins_count)
                        <form method="POST" action="{{ route('admin-roles.destroy', $role->id) }}" onsubmit="return confirm('Delete this role?')">
                          @csrf
                          <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                      @endunless
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
