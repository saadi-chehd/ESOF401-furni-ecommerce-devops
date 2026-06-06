@extends('layouts.admin')

@section('title')
    User Details
@endsection

@section('content')

    <main class="app-main">

        <div class="app-content">
            <div class="container-fluid">

                <div class="card shadow-sm border-0"
                     style="border-top:4px solid #4f6f52;">

                    <div class="card-body">

                        <h3>User Details</h3>

                        <hr>

                        <p>
                            <strong>ID:</strong>
                            {{ $user->id }}
                        </p>

                        <p>
                            <strong>Name:</strong>
                            {{ $user->name }}
                        </p>

                        <p>
                            <strong>Email:</strong>
                            {{ $user->email }}
                        </p>

                        <p>
                            <strong>Roles:</strong>

                            @foreach($user->roles as $role)

                                <span class="badge bg-success">
                                {{ $role->name }}
                            </span>

                            @endforeach

                        </p>

                    </div>

                </div>

            </div>
        </div>

    </main>

@endsection
