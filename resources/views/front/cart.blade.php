@extends('layouts.home')

@section('title','My Cart')

@section('content')

    <div class="container py-5">

        <h2 class="mb-4">
            Shopping Cart
        </h2>

        @if($cartItems->count())

            <table class="table table-bordered align-middle">

                <thead>
                <tr>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Qty</th>
                    <th>Total</th>
                    <th></th>
                </tr>
                </thead>

                <tbody>

                @php
                    $grandTotal = 0;
                @endphp

                @foreach($cartItems as $item)

                    @php
                        $total = $item->price * $item->quantity;
                        $grandTotal += $total;
                    @endphp

                    <tr>

                        <td width="120">

                            @if($item->product->image)
                                <img
                                    src="{{ asset('storage/'.$item->product->image) }}"
                                    class="img-fluid"
                                    style="max-height:80px"
                                >
                            @endif

                        </td>

                        <td>
                            {{ $item->product->title }}
                        </td>

                        <td>
                            ${{ $item->price }}
                        </td>

                        <td>
                            <form action="{{ route('cart.update',$item->id) }}"
                                  method="POST">

                                @csrf

                                <input
                                    type="number"
                                    name="quantity"
                                    min="1"
                                    value="{{ $item->quantity }}"
                                    style="width:80px;">

                                <button class="btn btn-sm btn-primary">
                                    Update
                                </button>

                            </form>
                        </td>

                        <td>
                            ${{ $total }}
                        </td>

                        <td>

                            <form
                                action="{{ route('cart.remove',$item->id) }}"
                                method="POST">

                                @csrf
                                @method('DELETE')

                                <button
                                    class="btn btn-danger btn-sm">

                                    Remove

                                </button>

                            </form>

                        </td>

                    </tr>

                @endforeach

                </tbody>

            </table>

            <div class="text-end">

                <h4>
                    Total: ${{ $grandTotal }}
                </h4>

                <a href="{{route('checkout')}}"
                   class="btn btn-success">

                    Checkout

                </a>

            </div>

        @else

            <div class="alert alert-info">
                Cart is empty.
            </div>

        @endif

    </div>

@endsection
