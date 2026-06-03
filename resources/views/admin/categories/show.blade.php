@extends('layouts.admin')

@section('title') Category Details @endsection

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

        ```
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <h3 class="mb-0 section-title">🌿 Category Details</h3>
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
                                <td>{{ $category->id }}</td>
                            </tr>

                            <tr>
                                <th>Title</th>
                                <td>{{ $category->title }}</td>
                            </tr>

                            <tr>
                                <th>Parent</th>
                                <td>
                                    @if($category->parent)
                                        {{ $category->parent->title }}
                                    @else
                                        Main Category
                                    @endif
                                </td>
                            </tr>

                            <tr>
                                <th>Keywords</th>
                                <td>{{ $category->keywords }}</td>
                            </tr>

                            <tr>
                                <th>Description</th>
                                <td>{{ $category->description }}</td>
                            </tr>

                            <tr>
                                <th>Status</th>
                                <td>
                                    @if($category->status)
                                        <span class="badge-active">Active</span>
                                    @else
                                        <span class="badge-inactive">Passive</span>
                                    @endif
                                </td>
                            </tr>

                            <tr>
                                <th>Image</th>
                                <td>
                                    @if($category->image)
                                        <img src="{{ asset('storage/' . $category->image) }}"
                                             width="180"
                                             style="border-radius:10px;">
                                    @else
                                        No image
                                    @endif
                                </td>
                            </tr>
                            </tbody>
                        </table>

                        <hr>

                        <h6 class="section-title">🌱 Sub Categories</h6>

                        @if($category->children->count())
                            <table class="table earth-table table-bordered">
                                <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Status</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($category->children as $child)
                                    <tr>
                                        <td>{{ $child->id }}</td>
                                        <td>{{ $child->title }}</td>
                                        <td>
                                            @if($child->status)
                                                <span class="badge-active">Active</span>
                                            @else
                                                <span class="badge-inactive">Passive</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        @else
                            <p class="text-muted">No sub categories found.</p>
                        @endif

                        <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary mt-3">
                            Back
                        </a>

                    </div>
                </div>

            </div>
        </div>
        ```

    </main>

@endsection
