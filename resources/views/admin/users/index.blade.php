@extends('layouts.admin')

@section('title')
    Users List
@endsection

@section('content')

    <main class="app-main">

        <div class="app-content">
            <div class="container-fluid">

                <div class="card shadow-sm border-0"
                     style="border-top:4px solid #4f6f52;">

                    <div class="card-body">

                        <h3 class="mb-4">
                            Users List
                        </h3>

                        @if(session('success'))
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif

                        @if(session('error'))
                            <div class="alert alert-danger">{{ session('error') }}</div>
                        @endif

                        <div class="table-responsive">
                        <table class="table table-hover align-middle">

                            <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Roles</th>
                                <th>Actions</th>
                            </tr>
                            </thead>

                            <tbody>

                            @foreach($users as $user)

                                <tr>

                                    <td>{{ $user->id }}</td>

                                    <td>{{ $user->name }}</td>

                                    <td>{{ $user->email }}</td>

                                    <td>

                                        @foreach($user->roles as $role)

                                            <span class="badge bg-success">
                                            {{ $role->name }}
                                        </span>

                                        @endforeach

                                    </td>

                                    <td>

                                        <a href="{{ route('admin.users.show',$user->id) }}"
                                           class="btn btn-info btn-sm text-white">
                                            Show
                                        </a>

                                        <a href="{{ route('admin.users.edit',$user->id) }}"
                                           class="btn btn-warning btn-sm">
                                            Edit
                                        </a>

                                        @if($user->id !== auth()->id())
                                            <form
                                                action="{{ route('admin.users.destroy',$user->id) }}"
                                                method="POST"
                                                class="d-inline">

                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Delete this user?')">
                                                    Delete
                                                </button>

                                            </form>
                                        @else
                                            <button class="btn btn-secondary btn-sm" disabled title="You cannot delete your own account">
                                                Current
                                            </button>
                                        @endif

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

    </main>

@endsection
