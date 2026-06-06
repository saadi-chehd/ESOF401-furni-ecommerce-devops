@extends('layouts.home')

@section('title')
    Products
@endsection

@section('content')

    <div class="untree_co-section product-section before-footer-section">

        <div class="container">

            <div class="row">

                @foreach($products as $product)

                    <div class="col-12 col-md-4 col-lg-3 mb-5">

                        <a class="product-item"
                           href="{{ route('front.product.show', $product->id) }}">

                            <img
                                src="{{ asset('storage/'.$product->image) }}"
                                class="img-fluid product-thumbnail"
                                style="height:250px;width:100%;object-fit:cover;"
                            >

                            <h3 class="product-title">
                                {{ $product->title }}
                            </h3>

                            <strong class="product-price">
                                ${{ $product->price }}
                            </strong>

                        </a>

                    </div>

                @endforeach

            </div>

        </div>

    </div>

@endsection
