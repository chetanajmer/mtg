@extends('layouts.app')

@section('content')
<style>
  .us .us-note { color: #6b7280; font-size: 13px; }
  .us .table td { vertical-align: middle; }
  .us-black, .us-black:hover, .us-black:focus { background: #1d2430; border-color: #1d2430; color: #fff; }
  .us .us-tag { display: inline-block; padding: 2px 10px; border-radius: 10px; font-size: 12px; background: #eef0f3; color: #15171a; }
  .us .us-tag.old { background: #fdf0d5; color: #7a4d00; }
</style>
<div class="content-page">
  <div class="content">
    <div class="container us">
      <div class="row">
        <div class="col-sm-12">
          <div class="pull-right m-t-15">
            <a href="{{ route('admin-roles.index') }}" class="btn btn-default">Roles &amp; Permissions</a>
            <button type="button" class="btn us-black" data-user-add>Add user</button>
          </div>
          <h4 class="page-title">Users</h4>
          <p class="us-note">People who can log in to this admin panel. What they can open depends on their role.</p>
        </div>
      </div>

      <div class="card-box">
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Action</th></tr></thead>
            <tbody>
              @foreach($superadmins as $admin)
                <tr><td>{{ $admin->name }}</td><td>{{ $admin->email }}</td><td><span class="us-tag">Super Admin</span></td><td></td></tr>
              @endforeach
              @foreach($users as $user)
                <tr>
                  <td>{{ $user->name ?: '(no name)' }}</td>
                  <td>{{ $user->email ?: '-' }}</td>
                  <td>
                    @if($user->adminRole)
                      <span class="us-tag">{{ $user->adminRole->name }}</span>
                    @else
                      <span class="us-tag old">Old permissions, choose a role</span>
                    @endif
                  </td>
                  <td style="white-space: nowrap;">
                    <button type="button" class="btn btn-sm us-black" data-user-edit="{{ $user->id }}">Edit</button>
                    <button type="button" class="btn btn-sm btn-danger" data-user-delete="{{ $user->id }}" data-name="{{ $user->name ?: 'this user' }}">Delete</button>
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

<div id="user-modal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="user-modal-title">
  <div class="modal-dialog">
    <form class="modal-content" id="user-form" novalidate autocomplete="off">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button>
        <h4 class="modal-title" id="user-modal-title">Add user</h4>
      </div>
      <div class="modal-body">
        <div class="alert alert-danger" id="user-error" role="alert" style="display: none;"></div>
        <input type="hidden" name="id">
        <div class="row">
          <div class="col-md-6 form-group"><label for="user-name">Name</label><input type="text" id="user-name" name="name" class="form-control" maxlength="100"></div>
          <div class="col-md-6 form-group"><label for="user-email">Email</label><input type="email" id="user-email" name="email" class="form-control" maxlength="190"></div>
          <div class="col-md-6 form-group">
            <label for="user-password">Password</label>
            <input type="password" id="user-password" name="password" class="form-control" autocomplete="new-password">
            <small class="text-muted" id="user-password-hint"></small>
          </div>
          <div class="col-md-6 form-group">
            <label for="user-role">Role</label>
            <select id="user-role" name="role_id" class="form-control">
              <option value="">Choose a role</option>
              @foreach($roles as $role)
                <option value="{{ $role->id }}" data-description="{{ $role->description }}">{{ $role->name }}</option>
              @endforeach
            </select>
            <small class="text-muted" id="user-role-hint"></small>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn us-black">Save</button>
      </div>
    </form>
  </div>
</div>

@push('custom-scripts')
<script>
(function () {
    var form = $('#user-form'), error = $('#user-error'), token = '{{ csrf_token() }}';

    function send(url, data) {
        return $.ajax({ url: url, method: 'POST', dataType: 'json', data: $.extend({ _token: token }, data) });
    }
    function message(xhr) {
        var body = xhr.responseJSON || {};
        var first = body.errors ? body.errors[Object.keys(body.errors)[0]][0] : null;
        return first || body.message || 'Could not save. Please try again.';
    }
    function roleHint() {
        var option = $('#user-role option:selected');
        $('#user-role-hint').text(option.data('description') || (form.data('old') ? 'Keeps the old permissions until you choose a role.' : ''));
    }
    function open(user) {
        form[0].reset();
        error.hide();
        form.data('old', !!(user && !user.role_id));
        $('#user-modal-title').text(user ? 'Edit user' : 'Add user');
        $('#user-password-hint').text(user ? 'Leave blank to keep the current password.' : 'At least 8 characters.');
        ['id', 'name', 'email', 'role_id'].forEach(function (name) { form.find('[name=' + name + ']').val(user && user[name] ? user[name] : ''); });
        roleHint();
        $('#user-modal').modal('show');
    }

    $('#user-role').on('change', roleHint);
    $('[data-user-add]').on('click', function () { open(null); });
    $('[data-user-edit]').on('click', function () {
        send('{{ route('findadminuser') }}', { id: $(this).data('user-edit') }).done(open).fail(function (xhr) { alert(message(xhr)); });
    });
    $('[data-user-delete]').on('click', function () {
        if (!confirm('Delete ' + $(this).data('name') + '? They will no longer be able to log in.')) { return; }
        send('{{ route('deleteadminuser') }}', { id: $(this).data('user-delete') })
            .done(function () { location.reload(); }).fail(function (xhr) { alert(message(xhr)); });
    });
    form.on('submit', function (e) {
        e.preventDefault();
        var data = {}, button = form.find('[type=submit]').prop('disabled', true);
        form.serializeArray().forEach(function (field) { data[field.name] = field.value; });
        send(data.id ? '{{ route('updateadminuser') }}' : '{{ route('addadminuser') }}', data)
            .done(function () { location.reload(); })
            .fail(function (xhr) { error.text(message(xhr)).show(); button.prop('disabled', false); });
    });
})();
</script>
@endpush
@endsection
