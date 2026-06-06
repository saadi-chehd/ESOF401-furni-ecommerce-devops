@extends('layouts.home')

@section('title')
    Checkout
@endsection

@section('content')

    <div class="container py-5">

        <h2 class="mb-4">
            Checkout
        </h2>

        <form action="{{ route('place.order') }}" method="POST">

            @csrf

            <div class="row">

                <div class="col-md-7">

                    <div class="mb-3">
                        <label>Name</label>

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            required
                            value="{{ auth()->user()->name }}">
                    </div>

                    <div class="mb-3">
                        <label>Email</label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            required
                            value="{{ auth()->user()->email }}">
                    </div>

                    <div class="mb-3">
                        <label>Phone</label>

                        <input
                            type="text"
                            name="phone"
                            class="form-control">
                    </div>

                    <div class="mb-3">
                        <label>Address</label>

                        <textarea
                            name="address"
                            class="form-control"
                            rows="4"
                            required></textarea>
                    </div>

                    <div class="row">

                        <div class="col-md-4">
                            <input
                                type="text"
                                name="city"
                                class="form-control"
                                placeholder="City">
                        </div>

                        <div class="col-md-4">
                            <input
                                type="text"
                                name="country"
                                class="form-control"
                                placeholder="Country">
                        </div>

                        <div class="col-md-4">
                            <input
                                type="text"
                                name="zip_code"
                                class="form-control"
                                placeholder="ZIP Code">
                        </div>

                    </div>

                </div>

                <div class="col-md-5">

                    <div class="card">

                        <div class="card-body">

                            <h4>Order Summary</h4>

                            <hr>

                            <p>
                                Subtotal:
                                ${{ number_format($subtotal,2) }}
                            </p>

                            <p>
                                Shipping:
                                ${{ number_format($shippingPrice,2) }}
                            </p>

                            <h4>
                                Total:
                                ${{ number_format($total,2) }}
                            </h4>

                            <button
                                class="btn btn-success w-100 mt-3">

                                Place Order

                            </button>

                        </div>

                    </div>

                </div>

            </div>

        </form>

    </div>

@endsection
