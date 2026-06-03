@extends('layouts.admin')

@section('title','Dashboard')

@section('content')
    <div class="container-fluid">

        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-success">
                    <div class="inner">
                        <h3>{{ $categoriesCount ?? 0 }}</h3>
                        <p>Categories</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-primary">
                    <div class="inner">
                        <h3>{{ $productsCount ?? 0 }}</h3>
                        <p>Products</p>
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection
