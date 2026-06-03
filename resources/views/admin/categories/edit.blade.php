@extends('layouts.admin')
@section('title') Edit Category @endsection
@section('content')
    <main class="app-main">
        <!--begin::App Content Header-->
        <div class="app-content-header">
            <!--begin::Container-->
            <div class="container-fluid">
                <!--begin::Row-->
                <div class="row">
                    <div class="col-sm-6">
                        <h3 class="mb-0">Add Category</h3>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="#">Home</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Edit Category</li>
                        </ol>
                    </div>
                </div>
                <!--end::Row-->
            </div>
            <!--end::Container-->
        </div>
        <!--end::App Content Header-->
        <!--begin::App Content-->
        <div class="app-content">
            <!--begin::Container-->
            <div class="container-fluid">

                <div class="card card-primary card-outline mb-4">
                    <!--begin::Header-->
                    <div class="card-header">
                        <div class="card-title">Quick Example</div>
                    </div>
                    <!--end::Header-->
                    <!--begin::Form-->
                    <form action="{{ route('admin.categories.update', $category->id) }}" method="POST" enctype="multipart/form-data">
                        <!--begin::Body-->
                        @csrf
                        @method('PUT')
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Parent</label>
                                <select class="form-control" id="parent_id" name="parent_id">
                                    <option value="">Main Category</option>

                                    @foreach($categories as $parent)
                                        <option
                                            value="{{$parent->id}}"
                                            {{$category->parent_id == $parent->id ? 'selected' : ''}}
                                        >
                                            {{$parent->title}}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Title</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="title"
                                    name="title"
                                    value="{{$category->title}}"
                                />
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Keywords</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="keywords"
                                    name="keywords"
                                    value="{{$category->keywords}}"
                                />
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="description"
                                    name="description"
                                    value="{{$category->description}}"
                                />
                            </div>

                            <div class="input-group mb-3">
                                <input type="file" class="form-control" id="image" name="image" />
                                @if($category->image)
                                    <img src="{{asset('storage/'.$category->image)}}" width="120">
                                @endif
                                <label class="input-group-text" for="inputGroupFile02">Upload</label>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select id="status" name="status" class="form-control">
                                    <option value="1" {{$category->status ? 'selected' : ''}}>True</option>
                                    <option value="0" {{!$category->status ? 'selected' : ''}}>False</option>
                                </select>

                            </div>

                        </div>
                        <!--end::Body-->
                        <!--begin::Footer-->
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">Update</button>
                        </div>
                        <!--end::Footer-->
                    </form>
                    <!--end::Form-->
                </div>

            </div>
            <!--end::Container-->
        </div>
        <!--end::App Content-->
    </main>

@endsection

