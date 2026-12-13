<x-layouts.admin title="Add product">
    <a href="{{ route('admin.products.index') }}" class="text-decoration-none small d-inline-block mb-3"><i class="bi bi-arrow-left"></i> All products</a>

    <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.products.form')
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-brand"><i class="bi bi-check-lg me-1"></i>Add product</button>
            <a href="{{ route('admin.products.index') }}" class="btn btn-light">Cancel</a>
        </div>
    </form>
</x-layouts.admin>
