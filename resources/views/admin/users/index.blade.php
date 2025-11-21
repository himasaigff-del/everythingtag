@extends('layouts.app')

@section('content')
<div class="container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Manage Users</h2>
    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">Refresh</a>
  </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
  @endif

  <form method="GET" class="row mb-3">
    <div class="col-md-4">
      <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search name or email">
    </div>
    <div class="col-md-3">
      <select name="role" class="form-control">
        <option value="">All roles</option>
        @foreach($roles as $r)
          <option value="{{ $r }}" {{ request('role') === $r ? 'selected' : '' }}>{{ $r }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <button class="btn btn-primary">Search</button>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-striped">
      <thead>
        <tr>
          <th>#</th>
          <th>Name</th>
          <th>Email</th>
          <th>Roles</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($users as $user)
          <tr>
            <td>{{ $user->id }}</td>
            <td>{{ $user->name }}</td>
            <td>{{ $user->email }}</td>
            <td>
              {{ $user->roles->pluck('name')->join(', ') ?: '-' }}
            </td>
            <td style="min-width:220px;">
              <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-secondary">Edit</a>

              <!-- Change role form (inline) -->
              <form action="{{ route('admin.users.update', $user) }}" method="POST" style="display:inline-block; margin-left:6px;">
                @csrf
                @method('PUT')
                <select name="role" class="form-control form-control-sm" style="display:inline-block; width:140px;">
                  <option value="">-- Set role --</option>
                  @foreach($roles as $r)
                    <option value="{{ $r }}">{{ $r }}</option>
                  @endforeach
                </select>
                <button class="btn btn-sm btn-primary" type="submit">Save</button>
              </form>

              <!-- Delete -->
              <form action="{{ route('admin.users.destroy', $user) }}" method="POST" style="display:inline-block; margin-left:6px;">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-danger" type="submit"
                  onclick="return confirm('Delete user {{ addslashes($user->name) }}?')">Delete</button>
              </form>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5">No users found.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-3">
    {{ $users->links() }}
  </div>
</div>
@endsection
