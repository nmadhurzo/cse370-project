<x-layouts.admin title="VAT rates">
    <div class="admin-card" style="max-width: 720px">
        <p class="small text-body-secondary">
            VAT is added on top of the product price at checkout, at the rate of the product's category.
            Use 0 for categories with no VAT. Check the correct rates with the National Board of Revenue or your accountant;
            changes apply to new orders only.
        </p>

        <form method="POST" action="{{ route('admin.vat-rates.update') }}">
            @csrf
            @method('PUT')

            <table class="table align-middle mb-3">
                <thead>
                    <tr class="small text-body-secondary text-uppercase">
                        <th scope="col">Category</th>
                        <th scope="col" class="text-end">Products</th>
                        <th scope="col" style="width: 170px">VAT rate</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        @php
                            $field = "rates.{$category->id}";
                        @endphp
                        <tr>
                            <th scope="row" class="fw-semibold"><label for="rate-{{ $category->id }}">{{ $category->name }}</label></th>
                            <td class="text-end">{{ $category->products_count }}</td>
                            <td>
                                <div class="input-group input-group-sm">
                                    <input id="rate-{{ $category->id }}" type="number" name="rates[{{ $category->id }}]" value="{{ old($field, rtrim(rtrim($category->vat_rate, '0'), '.')) }}" min="0" max="100" step="0.01" required class="form-control text-end @error($field) is-invalid @enderror">
                                    <span class="input-group-text">%</span>
                                    @error($field)
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <button type="submit" class="btn btn-brand"><i class="bi bi-check-lg me-1"></i>Save VAT rates</button>
        </form>
    </div>
</x-layouts.admin>
