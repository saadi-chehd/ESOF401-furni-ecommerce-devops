<div class="card-body">
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <div class="mb-3">
        <label class="form-label">Category</label>
        <select name="category_id" class="form-control">
            <option value="">Select Category</option>

            @foreach($categories as $category)
                <option
                    value="{{ $category->id }}"
                    {{ old('category_id', $product->category_id ?? '') == $category->id ? 'selected' : '' }}
                >
                    {{$category->full_path}}
                </option>
            @endforeach
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Title</label>
        <input
            type="text"
            name="title"
            class="form-control"
            value="{{ old('title', $product->title ?? '') }}"
        >
    </div>

    <div class="mb-3">
        <label class="form-label">Keywords</label>
        <input
            type="text"
            name="keywords"
            class="form-control"
            value="{{ old('keywords', $product->keywords ?? '') }}"
        >
    </div>

    <div class="mb-3">
        <label class="form-label">Description</label>
        <input
            type="text"
            name="description"
            class="form-control"
            value="{{ old('description', $product->description ?? '') }}"
        >
    </div>

    <div class="mb-3">
        <label class="form-label">Details</label>
        <textarea
            name="detail"
            rows="5"
            class="form-control"
        >{{ old('detail', $product->detail ?? '') }}</textarea>
    </div>

    <div class="row">

        <div class="col-md-4">
            <label class="form-label">Price</label>
            <input
                type="number"
                step="0.01"
                name="price"
                class="form-control"
                value="{{ old('price', $product->price ?? '') }}"
            >
        </div>

        <div class="col-md-4">
            <label class="form-label">Stock</label>
            <input
                type="number"
                name="stock"
                class="form-control"
                value="{{ old('stock', $product->stock ?? '') }}"
            >
        </div>

        <div class="col-md-4">
            <label class="form-label">Min Stock</label>
            <input
                type="number"
                name="minstock"
                class="form-control"
                value="{{ old('minstock', $product->minstock ?? '') }}"
            >
        </div>

    </div>

    <div class="mt-3">
        <label class="form-label">Discount (%)</label>
        <input
            type="number"
            name="discount"
            class="form-control"
            value="{{ old('discount', $product->discount ?? '') }}"
        >
    </div>

        <div class="mt-3">
            <label class="form-label">Image</label>

            <input type="file" name="image" class="form-control">

            @if(!empty($product->image))
                <div class="mt-2">
                    <img src="{{ asset('storage/'.$product->image) }}"
                         width="120"
                         class="rounded border">
                </div>
            @endif
        </div>
    <div class="mt-3">
        <label class="form-label">Status</label>

        <select name="status" class="form-control">
            <option
                value="1"
                {{ old('status', $product->status ?? 1) == 1 ? 'selected' : '' }}
            >
                Active
            </option>

            <option
                value="0"
                {{ old('status', $product->status ?? 1) == 0 ? 'selected' : '' }}
            >
                Passive
            </option>
        </select>
    </div>

</div>
