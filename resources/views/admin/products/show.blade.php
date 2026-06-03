@extends('layouts.admin')

@section('title') Product Details @endsection

@section('content')

    <style>
        .earth-table {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 6px 18px rgba(0,0,0,0.08);
        }

        .earth-table thead {
            background: linear-gradient(90deg, #2f5d50, #3e7c67);
            color: #fff;
        }

        .earth-table th {
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-size: 12px;
        }

        .earth-table td {
            vertical-align: middle;
            background: #f6f8f6;
        }

        .badge-active {
            background: #3e7c67;
            color: white;
            padding: 5px 10px;
            border-radius: 8px;
            font-size: 12px;
        }

        .badge-inactive {
            background: #a94442;
            color: white;
            padding: 5px 10px;
            border-radius: 8px;
            font-size: 12px;
        }

        .section-title {
            color: #2f5d50;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .card-earth {
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(0,0,0,0.06);
        }
    </style>

    <main class="app-main">

        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <h3 class="mb-0 section-title">🌿 Product Details</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">

                <div class="card card-earth">
                    <div class="card-body">

                        <table class="table earth-table table-bordered">
                            <tbody>

                            <tr>
                                <th>ID</th>
                                <td>{{ $product->id }}</td>
                            </tr>

                            <tr>
                                <th>Title</th>
                                <td>{{ $product->title }}</td>
                            </tr>

                            <tr>
                                <th>Category</th>
                                <td>
                                    {{ $product->category->full_path ?? 'No Category' }}
                                </td>
                            </tr>

                            <tr>
                                <th>Keywords</th>
                                <td>{{ $product->keywords }}</td>
                            </tr>

                            <tr>
                                <th>Description</th>
                                <td>{{ $product->description }}</td>
                            </tr>

                            <tr>
                                <th>Details</th>
                                <td>{{ $product->detail }}</td>
                            </tr>

                            <tr>
                                <th>Price</th>
                                <td>${{ $product->price }}</td>
                            </tr>

                            <tr>
                                <th>Stock</th>
                                <td>{{ $product->stock }}</td>
                            </tr>

                            <tr>
                                <th>Min Stock</th>
                                <td>{{ $product->minstock }}</td>
                            </tr>

                            <tr>
                                <th>Discount</th>
                                <td>{{ $product->discount }}%</td>
                            </tr>

                            <tr>
                                <th>Status</th>
                                <td>
                                    @if($product->status)
                                        <span class="badge-active">Active</span>
                                    @else
                                        <span class="badge-inactive">Passive</span>
                                    @endif
                                </td>
                            </tr>

                            <tr>
                                <th>Image</th>
                                <td>
                                    @if($product->image)
                                        <img src="{{ asset('storage/'.$product->image) }}"
                                             width="180"
                                             style="border-radius:10px;">
                                    @else
                                        No image
                                    @endif
                                </td>
                            </tr>

                            </tbody>
                        </table>

                        <a href="{{ route('admin.products.index') }}"
                           class="btn btn-secondary mt-3">
                            Back
                        </a>

                    </div>
                </div>

            </div>
        </div>

    </main>

@endsection
