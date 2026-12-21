@extends('layouts.admin')

@section('title')
    Edit User
@endsection

@section('content')

    <main class="app-main">

        <div class="app-content">
            <div class="container-fluid">

                <div class="card shadow-sm border-0"
                     style="border-top:4px solid #4f6f52;">

                    <div class="card-body">

                        <h3>Edit User</h3>

                        <form
                            action="{{ route('admin.users.update',$user->id) }}"
                            method="POST">

                            @csrf
                            @method('PUT')

                            <div class="mb-3">

                                <label>Name</label>

                                <input
                                    type="text"
                                    name="name"
                                    class="form-control @error('name') is-invalid @enderror"
                                    value="{{ old('name', $user->name) }}"
                                    required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror

                            </div>

                            <div class="mb-3">

                                <label>Email</label>

                                <input
                                    type="email"
                                    name="email"
                                    class="form-control @error('email') is-invalid @enderror"
                                    value="{{ old('email', $user->email) }}"
                                    required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror

                            </div>

                            <div class="mb-3">

                                <label>Roles</label>

                                @foreach($roles as $role)

                                    <div class="form-check">

                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="roles[]"
                                            value="{{ $role->id }}"

                                            {{ $user->roles->contains($role->id) ? 'checked' : '' }}>

                                        <label class="form-check-label">

                                            {{ $role->name }}

                                        </label>

                                    </div>

                                @endforeach
                                @error('roles')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                                @error('roles.*')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror

                            </div>

                            <button
                                class="btn"
                                style="background:#4f6f52;color:white;">

                                Update User

                            </button>

                        </form>

                    </div>

                </div>

            </div>
        </div>

    </main>

@endsection
