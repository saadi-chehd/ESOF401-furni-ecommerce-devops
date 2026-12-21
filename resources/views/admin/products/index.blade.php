@extends('layouts.admin')

@section('title') Products List @endsection

@section('content')
    <main class="app-main">

        <!-- Header -->
        <div class="app-content-header">
            <div class="container-fluid">

                <div class="row align-items-center mb-3">

                    <div class="col-sm-3">
                        <a href="/admin/products/create"
                           class="btn"
                           style="background:#4f6f52; color:white;">
                            + Add Product
                        </a>
                    </div>

                    <div class="col-sm-4">
                        <h3 class="mb-0" style="color:#3f5f45;">
                            Products List
                        </h3>
                    </div>

                    <div class="col-sm-5">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="#">Home</a></li>
                            <li class="breadcrumb-item active">Products</li>
                        </ol>
                    </div>

                </div>

            </div>
        </div>

        <!-- Table Section -->
        <div class="app-content">
            <div class="container-fluid">

                <div class="card shadow-sm border-0" style="border-top:4px solid #4f6f52;">

                    <div class="card-body p-0">

                        <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">

                            <thead style="background:#3f5f45; color:white;">
                            <tr>
                                <th>ID</th>
                                <th>Category</th>
                                <th>Title</th>
                                <th>Keywords</th>
                                <th>Description</th>
                                <th>Details</th>
                                <th>Image</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Min Stock</th>
                                <th>Discount</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                            </thead>

                            <tbody>

                            @forelse($products as $product)

                                <tr>

                                    <td>{{ $product->id }}</td>

                                    <td>
                                        {{$product->category->title ?? 'No Category'}}
                                    </td>

                                    <td><strong>{{ $product->title }}</strong></td>

                                    <td>{{ $product->keywords }}</td>

                                    <td>{{ $product->description }}</td>

                                    <td>{{ \Illuminate\Support\Str::limit($product->detail, 80) }}</td>

                                    <td>
                                        @if($product->image)
                                            <img src="{{ $product->image_url }}"
                                                 width="60"
                                                 class="rounded"
                                                 style="height:60px;object-fit:cover;">
                                        @endif
                                    </td>

                                    <td>{{ $product->price }}</td>

                                    <td>{{ $product->stock }}</td>

                                    <td>{{ $product->minstock }}</td>

                                    <td>{{ $product->discount }}</td>

                                    <td>
                                        @if($product->status)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-danger">Passive</span>
                                        @endif
                                    </td>
                                    <td>

                                        <a href="{{ route('admin.products.show', $product->id) }}"
                                           class="btn btn-sm btn-info text-white">
                                            Show
                                        </a>

                                        <a href="{{ route('admin.products.edit', $product->id) }}"
                                           class="btn btn-sm btn-warning">
                                            Edit
                                        </a>

                                        <form action="{{ route('admin.products.destroy', $product->id) }}"
                                              method="POST"
                                              class="d-inline">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Delete this product?')">
                                                Delete
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="13" class="text-center py-4">
                                        No products found.
                                    </td>
                                </tr>

                            @endforelse

                            </tbody>

                        </table>
                        </div>

                    </div>

                </div>

            </div>
        </div>

    </main>
@endsection
