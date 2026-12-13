{{-- Shared by create and edit. Expects $product and $categories. --}}
@php($creating = ! $product->exists)

<div class="row g-3">
    <div class="col-lg-8">
        <section class="admin-card mb-3">
            <h2 class="admin-card-title">Details</h2>
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="name" class="form-label small">Name</label>
                    <input id="name" name="name" value="{{ old('name', $product->name) }}" maxlength="120" required class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Sundarbans Khalisha Honey">
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="sku" class="form-label small">SKU</label>
                    <input id="sku" name="sku" value="{{ old('sku', $product->sku) }}" maxlength="40" required class="form-control text-uppercase @error('sku') is-invalid @enderror" placeholder="HON-004">
                    @error('sku') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label for="slug" class="form-label small">Web address</label>
                    <div class="input-group">
                        <span class="input-group-text small text-body-secondary">/products/</span>
                        <input id="slug" name="slug" value="{{ old('slug', $product->slug) }}" maxlength="140" class="form-control @error('slug') is-invalid @enderror" placeholder="Made from the name if left empty">
                        @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="category_id" class="form-label small">Category</label>
                    <select id="category_id" name="category_id" required class="form-select @error('category_id') is-invalid @enderror">
                        <option value="">Choose a category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' (hidden)' }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="origin" class="form-label small">Origin <span class="text-body-secondary">(district or farm)</span></label>
                    <input id="origin" name="origin" value="{{ old('origin', $product->origin) }}" maxlength="80" class="form-control @error('origin') is-invalid @enderror" placeholder="e.g. Rajshahi">
                    @error('origin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6">
                    <label for="price" class="form-label small">Price</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">৳</span>
                        <input id="price" name="price" type="number" step="0.01" min="1" value="{{ old('price', $product->price) }}" required class="form-control @error('price') is-invalid @enderror">
                        @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="col-sm-6">
                    <label for="unit" class="form-label small">Sold per</label>
                    <input id="unit" name="unit" value="{{ old('unit', $product->unit) }}" maxlength="30" required class="form-control @error('unit') is-invalid @enderror" placeholder="e.g. 1 kg, 500 g, 12 pcs">
                    @error('unit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label for="description" class="form-label small">Description</label>
                    <textarea id="description" name="description" rows="4" maxlength="2000" class="form-control @error('description') is-invalid @enderror">{{ old('description', $product->description) }}</textarea>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="admin-card mb-3">
            <h2 class="admin-card-title">Visibility</h2>
            <div class="form-check form-switch mb-2">
                <input type="hidden" name="is_active" value="0">
                <input id="is_active" type="checkbox" role="switch" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $product->is_active))>
                <label for="is_active" class="form-check-label">Show in store</label>
            </div>
            <div class="form-check form-switch">
                <input type="hidden" name="is_featured" value="0">
                <input id="is_featured" type="checkbox" role="switch" name="is_featured" value="1" class="form-check-input" @checked(old('is_featured', $product->is_featured))>
                <label for="is_featured" class="form-check-label">Feature on home page</label>
            </div>
        </section>

        <section class="admin-card mb-3">
            <h2 class="admin-card-title">Photo</h2>
            <div class="admin-photo mb-3">
                @if ($product->exists)
                    <x-product-image :product="$product" />
                @else
                    <div class="product-image product-image-placeholder"><span>🌿</span></div>
                @endif
            </div>
            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm @error('image') is-invalid @enderror">
            @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <small class="d-block text-body-secondary mt-1">JPG, PNG or WebP, at least 300 × 300 px, up to 2 MB. Square photos look best.</small>
            @if ($product->image_path)
                <div class="form-check mt-2">
                    <input id="remove_image" type="checkbox" name="remove_image" value="1" class="form-check-input">
                    <label for="remove_image" class="form-check-label small">Remove photo (show the emoji instead)</label>
                </div>
            @endif
        </section>

        <section class="admin-card mb-3">
            <h2 class="admin-card-title">Stock</h2>
            @if ($creating)
                <label for="opening_stock" class="form-label small">Opening stock</label>
                <input id="opening_stock" name="opening_stock" type="number" min="0" value="{{ old('opening_stock', 0) }}" required class="form-control mb-3 @error('opening_stock') is-invalid @enderror">
                @error('opening_stock') <div class="invalid-feedback mt-n2 mb-3">{{ $message }}</div> @enderror
            @endif
            <label for="low_stock_threshold" class="form-label small">Warn when stock falls to</label>
            <input id="low_stock_threshold" name="low_stock_threshold" type="number" min="0" value="{{ old('low_stock_threshold', $product->inventory?->low_stock_threshold ?? 10) }}" required class="form-control @error('low_stock_threshold') is-invalid @enderror">
            @error('low_stock_threshold') <div class="invalid-feedback">{{ $message }}</div> @enderror
            @unless ($creating)
                <small class="d-block text-body-secondary mt-2">To add or remove units, use "Adjust stock" below.</small>
            @endunless
        </section>
    </div>
</div>
