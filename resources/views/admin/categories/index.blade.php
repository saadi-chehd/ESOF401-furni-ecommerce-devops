@extends('layouts.admin')

@section('title') Categories List @endsection

@section('content')
    <main class="app-main">

        <!-- Header -->
        <div class="app-content-header">
            <div class="container-fluid">

                <div class="row align-items-center mb-3">

                    <div class="col-sm-3">
                        <a href="/admin/categories/create"
                           class="btn"
                           style="background:#4f6f52; color:white;">
                            + Add Category
                        </a>
                    </div>

                    <div class="col-sm-4">
                        <h3 class="mb-0" style="color:#3f5f45;">
                            Categories List
                        </h3>
                    </div>

                    <div class="col-sm-5">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="#">Home</a></li>
                            <li class="breadcrumb-item active">Categories</li>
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

                        <table class="table table-hover align-middle mb-0">

                            <thead style="background:#3f5f45; color:white;">
                            <tr>
                                <th>ID</th>
                                <th>Parent</th>
                                <th>Title</th>
                                <th>Keywords</th>
                                <th>Description</th>
                                <th>Image</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                            </thead>

                            <tbody>

                            @forelse($categories as $category)

                                <tr>

                                    <td>{{ $category->id }}</td>

                                    <td>
                                        @if($category->parent_id && $category->parent_id != 0)
                                            <span class="badge" style="background:#6b8e5a;">
                                            {{ $category->full_path }}
                                        </span>
                                        @else
                                            <span class="badge bg-secondary">Main Category</span>
                                        @endif
                                    </td>

                                    <td><strong>{{ $category->title }}</strong></td>

                                    <td>{{ $category->keywords }}</td>

                                    <td>{{ $category->description }}</td>

                                    <td>
                                        @if($category->image)
                                            <img src="{{ $category->image_url }}"
                                                 width="60"
                                                 style="border-radius:8px;height:60px;object-fit:cover;">
                                        @endif
                                    </td>

                                    <td>
                                        @if($category->status)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-danger">Passive</span>
                                        @endif
                                    </td>

                                    <td>

                                        <a href="{{ route('admin.categories.show', $category->id) }}"
                                           class="btn btn-sm btn-info text-white">
                                            Show
                                        </a>

                                        <a href="{{ route('admin.categories.edit', $category->id) }}"
                                           class="btn btn-sm btn-warning">
                                            Edit
                                        </a>

                                        <form action="{{ route('admin.categories.destroy', $category->id) }}"
                                              method="POST"
                                              class="d-inline">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Delete this category?')">
                                                Delete
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        No categories found.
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

