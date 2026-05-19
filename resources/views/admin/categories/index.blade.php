@extends('layouts.admin')
@section('title') Category List @endsection
@section('content')
    <main class="app-main">
        <!--begin::App Content Header-->
        <div class="app-content-header">
            <!--begin::Container-->
            <div class="container-fluid">
                <!--begin::Row-->
                <div class="row">
                    <div class="col-sm-2">
                    <button href="/admin/categories/" type="button" class="btn btn-info mb-2">Add Category</button>
                    </div>
                    <div class="col-sm-4">
                        <h3 class="mb-0">Title</h3>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="#">Home</a></li>
                            <li class="breadcrumb-item active" aria-current="page">CategoryList</li>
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
                Content Area
            </div>
            <!--end::Container-->
        </div>
        <!--end::App Content-->
    </main>

@endsection

