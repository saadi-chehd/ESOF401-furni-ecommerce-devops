@extends('layouts.admin')

@section('title')
    Orders List
@endsection

@section('content')

    <main class="app-main">

        <div class="app-content-header">
            <div class="container-fluid">

                <div class="row">

                    <div class="col-sm-6">
                        <h3 style="color:#3f5f45;">
                            Orders List
                        </h3>
                    </div>

                </div>

            </div>
        </div>

        <div class="app-content">

            <div class="container-fluid">

                <div class="card shadow-sm border-0"
                     style="border-top:4px solid #4f6f52;">

                    <div class="card-body p-0">

                        <table class="table table-hover">

                            <thead style="background:#3f5f45;color:white;">

                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Email</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th></th>
                            </tr>

                            </thead>

                            <tbody>

                            @foreach($orders as $order)

                                <tr>

                                    <td>
                                        {{ $order->id }}
                                    </td>

                                    <td>
                                        {{ $order->name }}
                                    </td>

                                    <td>
                                        {{ $order->email }}
                                    </td>

                                    <td>
                                        ${{ $order->total }}
                                    </td>

                                    <td>

                                        @if($order->status == 'New')
                                            <span class="badge bg-warning">
                                            New
                                        </span>
                                        @elseif($order->status == 'Completed')
                                            <span class="badge bg-success">
                                            Completed
                                        </span>
                                        @elseif($order->status == 'Cancelled')
                                            <span class="badge bg-danger">
                                            Cancelled
                                        </span>
                                        @else
                                            <span class="badge bg-info">
                                            {{ $order->status }}
                                        </span>
                                        @endif

                                    </td>

                                    <td>

                                        <a href="{{ route('admin.orders.show',$order->id) }}"
                                           class="btn btn-sm btn-info text-white">

                                            Show

                                        </a>

                                    </td>

                                </tr>

                            @endforeach

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </main>

@endsection
