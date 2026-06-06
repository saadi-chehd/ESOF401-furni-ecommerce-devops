@extends('layouts.admin')

@section('title')
    Admin Dashboard
@endsection

@section('content')

    <main class="app-main">

        <div class="app-content">

            <div class="container-fluid">

                <!-- HERO SECTION -->
                <div class="card border-0 shadow-lg mb-4 overflow-hidden"
                     style="background:linear-gradient(135deg,#3f5f45,#5d8065);">

                    <div class="row align-items-center">

                        <div class="col-md-7 p-5">

                            <h1 class="text-white fw-bold mb-3">
                                Welcome Back,
                                {{ Auth::user()->name }}
                            </h1>

                            <p class="text-white fs-5">

                                Manage your furniture store, products,
                                categories, customers and orders from
                                one place.

                            </p>

                            <div class="mt-4">

                                <a href="{{ route('admin.products.index') }}"
                                   class="btn btn-light me-2">

                                    Manage Products

                                </a>

                                <a href="{{ route('admin.orders.index') }}"
                                   class="btn btn-outline-light">

                                    View Orders

                                </a>

                            </div>

                        </div>

                        <div class="col-md-5 text-center">

                            <img
                                src="{{ asset('assets/images/sofa.png') }}"
                                class="img-fluid"
                                style="max-height:300px;">

                        </div>

                    </div>

                </div>

                <!-- STATS -->
                <div class="row">

                    <div class="col-lg-3">

                        <div class="card shadow border-0">

                            <div class="card-body text-center">

                                <i class="bi bi-grid-fill fs-1 text-success"></i>

                                <h2 class="mt-3">
                                    {{ $categoriesCount }}
                                </h2>

                                <h5>
                                    Categories
                                </h5>

                            </div>

                        </div>

                    </div>

                    <div class="col-lg-3">

                        <div class="card shadow border-0">

                            <div class="card-body text-center">

                                <i class="bi bi-box-seam-fill fs-1 text-primary"></i>

                                <h2 class="mt-3">
                                    {{ $productsCount }}
                                </h2>

                                <h5>
                                    Products
                                </h5>

                            </div>

                        </div>

                    </div>

                    <div class="col-lg-3">

                        <div class="card shadow border-0">

                            <div class="card-body text-center">

                                <i class="bi bi-people-fill fs-1 text-warning"></i>

                                <h2 class="mt-3">
                                    {{ $usersCount }}
                                </h2>

                                <h5>
                                    Users
                                </h5>

                            </div>

                        </div>

                    </div>

                    <div class="col-lg-3">

                        <div class="card shadow border-0">

                            <div class="card-body text-center">

                                <i class="bi bi-cart-fill fs-1 text-danger"></i>

                                <h2 class="mt-3">
                                    {{ $ordersCount }}
                                </h2>

                                <h5>
                                    Orders
                                </h5>

                            </div>

                        </div>

                    </div>

                </div>

                <!-- RECENT ORDERS -->
                <div class="card shadow border-0 mt-4">

                    <div class="card-header"
                         style="background:#4f6f52;color:white;">

                        <h4 class="mb-0">
                            Recent Orders
                        </h4>

                    </div>

                    <div class="card-body">

                        <table class="table table-hover align-middle">

                            <thead>

                            <tr>

                                <th>ID</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Status</th>

                            </tr>

                            </thead>

                            <tbody>

                            @forelse($latestOrders as $order)

                                <tr>

                                    <td>
                                        #{{ $order->id }}
                                    </td>

                                    <td>
                                        {{ $order->name }}
                                    </td>

                                    <td>
                                        ${{ $order->total }}
                                    </td>

                                    <td>

                                        @if($order->status == 'New')

                                            <span class="badge bg-primary">
                                                New
                                            </span>

                                        @elseif($order->status == 'Accepted')

                                            <span class="badge bg-info">
                                                Accepted
                                            </span>

                                        @elseif($order->status == 'Onshipping')

                                            <span class="badge bg-warning">
                                                On Shipping
                                            </span>

                                        @elseif($order->status == 'Completed')

                                            <span class="badge bg-success">
                                                Completed
                                            </span>

                                        @else

                                            <span class="badge bg-danger">
                                                Cancelled
                                            </span>

                                        @endif

                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td colspan="4"
                                        class="text-center">

                                        No orders found

                                    </td>

                                </tr>

                            @endforelse

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </main>

@endsection
