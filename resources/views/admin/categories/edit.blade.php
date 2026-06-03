@extends('layouts.admin')
@section('title') Edit Category @endsection

@section('content')
    <main class="app-main">

        <!-- Header -->
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-sm-6">
                        <h3 class="mb-0">Edit Category</h3>
                    </div>

                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="{{ route('admin.index') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.categories.index') }}">Categories</a></li>
                            <li class="breadcrumb-item active">Edit</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="app-content">
            <div class="container-fluid">

                <div class="card card-outline card-warning shadow-sm">
                    <div class="card-header">
                        <h3 class="card-title">Update Category</h3>
                    </div>

                    <form action="{{ route('admin.categories.update', $category->id) }}"
                          method="POST"
                          enctype="multipart/form-data">

                        @csrf
                        @method('PUT')

                        <div class="card-body">

                            <!-- Parent -->
                            <div class="mb-3">
                                <label class="form-label">Parent Category</label>
                                <select class="form-control" name="parent_id">
                                    <option value="">Main Category</option>

                                    @foreach($categories as $parent)
                                        <option value="{{ $parent->id }}"
                                            {{ $category->parent_id == $parent->id ? 'selected' : '' }}>
                                            {{ $parent->title }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Title -->
                            <div class="mb-3">
                                <label class="form-label">Title</label>
                                <input type="text"
                                       name="title"
                                       class="form-control"
                                       value="{{ $category->title }}">
                            </div>

                            <!-- Keywords -->
                            <div class="mb-3">
                                <label class="form-label">Keywords</label>
                                <input type="text"
                                       name="keywords"
                                       class="form-control"
                                       value="{{ $category->keywords }}">
                            </div>

                            <!-- Description -->
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <input type="text"
                                       name="description"
                                       class="form-control"
                                       value="{{ $category->description }}">
                            </div>

                            <!-- Image -->
                            <div class="mb-3">
                                <label class="form-label">Image</label>

                                <input type="file" name="image" class="form-control mb-2">

                                @if($category->image)
                                    <img src="{{ asset('storage/'.$category->image) }}"
                                         width="100"
                                         class="rounded border">
                                @endif
                            </div>

                            <!-- Status -->
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="1" {{ $category->status ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ !$category->status ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>

                        </div>

                        <div class="card-footer d-flex justify-content-end">
                            <button type="submit" class="btn btn-warning">
                                Update Category
                            </button>
                        </div>

                    </form>
                </div>

            </div>
        </div>

    </main>
@endsection
