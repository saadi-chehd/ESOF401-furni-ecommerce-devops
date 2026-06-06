@extends('layouts.home')

@section('title')
    {{ $product->title }}
@endsection

@section('content')

    <div class="untree_co-section">

        <div class="container">

            <div class="row">

                <div class="col-md-6">

                    <img
                        src="{{ asset('storage/'.$product->image) }}"
                        class="img-fluid rounded"
                    >

                </div>

                <div class="col-md-6">

                    <h2>{{ $product->title }}</h2>

                    <h4 class="mb-3">
                        ${{ $product->price }}
                    </h4>

                    <p>
                        {{ $product->description }}
                    </p>

                    <hr>

                    <p>
                        {{ $product->detail }}
                    </p>

                </div>
                <div class="col-md-6">
                    <form action="{{route('cart.add', $product->id)}}" method="POST">
                        @csrf
                        <input type="number" name="quantity" value="1" min="1">
                        <button type="submit" class="btn btn-primary">
                            Add To Cart
                        </button>
                    </form>
                </div>

            </div>

        </div>

    </div>

@endsection
