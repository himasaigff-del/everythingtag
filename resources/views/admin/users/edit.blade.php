@extends('layouts.app')

@section('content')
<div class="container">
  <h2>Edit User: {{ $user->name }}</h2>

  <form action="{{ route('admin.users.update', $user) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="mb-3">
      <label class="form-label">Name</label>
      <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control">
    </div>

    <div class="mb-3">
      <label class="form-label">Email</label>
      <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control">
    </div>

    <div class="mb-3">
      <label class="form-label">Role</label>
      <select name="role" class="form-control">
        <option value="">-- none --</option>
        @foreach($roles as $r)
          <option value="{{ $r }}" {{ $user->hasRole($r) ? 'selected' : '' }}>{{ $r }}</option>
        @endforeach
      </select>
    </div>

    <button class="btn btn-primary">Save</button>
    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Cancel</a>
  </form>
</div>
@endsection
