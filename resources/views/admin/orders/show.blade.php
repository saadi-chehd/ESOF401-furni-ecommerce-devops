@extends('layouts.admin')

@section('title')
    Order Details
@endsection

@section('content')

    <main class="app-main">

        <div class="app-content">

            <div class="container-fluid">

                <div class="card shadow-sm border-0"
                     style="border-top:4px solid #4f6f52;">

                    <div class="card-body">

                        <h3>
                            Order #{{ $order->id }}
                        </h3>

                        <hr>

                        <p>
                            <strong>Name:</strong>
                            {{ $order->name }}
                        </p>

                        <p>
                            <strong>Email:</strong>
                            {{ $order->email }}
                        </p>

                        <p>
                            <strong>Total:</strong>
                            ${{ $order->total }}
                        </p>

                        <hr>

                        <h5>
                            Products
                        </h5>

                        <table class="table">

                            <thead>

                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Qty</th>
                                <th>Total</th>
                            </tr>

                            </thead>

                            <tbody>

                            @foreach($order->items as $item)

                                <tr>

                                    <td>
                                        {{ $item->product_title }}
                                    </td>

                                    <td>
                                        ${{ $item->price }}
                                    </td>

                                    <td>
                                        {{ $item->quantity }}
                                    </td>

                                    <td>
                                        ${{ $item->total }}
                                    </td>

                                </tr>

                            @endforeach

                            </tbody>

                        </table>

                        <hr>

                        <form
                            action="{{ route('admin.orders.updateStatus',$order->id) }}"
                            method="POST">

                            @csrf
                            @method('PUT')

                            <select
                                name="status"
                                class="form-control mb-3">

                                <option value="New">
                                    New
                                </option>

                                <option value="Accepted">
                                    Accepted
                                </option>

                                <option value="OnShipping">
                                    On Shipping
                                </option>

                                <option value="Completed">
                                    completed
                                </option>

                                <option value="Cancelled">
                                    Cancelled
                                </option>

                            </select>

                            <button
                                class="btn"
                                style="background:#4f6f52;color:white;">

                                Update Status

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </main>

@endsection
