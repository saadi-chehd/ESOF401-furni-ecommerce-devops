@extends('layouts.admin')

@section('title') Add Category @endsection

@section('content')

    <main class="app-main">

        <!-- Header -->
        <div class="app-content-header">
            <div class="container-fluid">

                <div class="row align-items-center">

                    <div class="col-sm-6">
                        <h3 style="color:#3f5f45;">Add Category</h3>
                    </div>

                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="#">Home</a></li>
                            <li class="breadcrumb-item active">Add Category</li>
                        </ol>
                    </div>

                </div>

            </div>
        </div>

        <!-- Form -->
        <div class="app-content">
            <div class="container-fluid">

                <div class="card shadow-sm border-0"
                     style="border-top:4px solid #4f6f52;">

                    <div class="card-header"
                         style="background:#3f5f45; color:white;">
                        <h5 class="mb-0">Create New Category</h5>
                    </div>

                    <form action="{{ route('admin.categories.store') }}"
                          method="POST"
                          enctype="multipart/form-data">

                        @csrf

                        <div class="card-body">

                            <!-- Parent -->
                            <div class="mb-3">
                                <label class="form-label">Parent Category</label>

                                <select name="parent_id"
                                        class="form-control">

                                    <option value="">Main Category</option>

                                    @foreach($categories as $category)

                                        <option value="{{ $category->id }}">
                                            {{ $category->full_path ?? $category->title }}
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
                                       required>
                            </div>

                            <!-- Keywords -->
                            <div class="mb-3">
                                <label class="form-label">Keywords</label>
                                <input type="text"
                                       name="keywords"
                                       class="form-control">
                            </div>

                            <!-- Description -->
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <input type="text"
                                       name="description"
                                       class="form-control">
                            </div>

                            <!-- Image -->
                            <div class="mb-3">
                                <label class="form-label">Image</label>
                                <input type="file"
                                       name="image"
                                       class="form-control">
                            </div>

                            <!-- Status -->
                            <div class="mb-3">
                                <label class="form-label">Status</label>

                                <select name="status"
                                        class="form-control">

                                    <option value="1">Active</option>
                                    <option value="0">Passive</option>

                                </select>
                            </div>

                        </div>

                        <!-- Footer -->
                        <div class="card-footer">
                            <button type="submit"
                                    class="btn"
                                    style="background:#4f6f52; color:white;">
                                Save Category
                            </button>
                        </div>

                    </form>

                </div>

            </div>
        </div>

    </main>

@endsection
