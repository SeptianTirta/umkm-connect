<div class="grid grid-2">
    <div class="form-group">
        <label for="name" class="form-label">Nama Produk / Jasa</label>
        <input
            type="text"
            id="name"
            name="name"
            value="{{ old('name', $product?->name) }}"
            class="form-control @error('name') is-invalid @enderror"
            maxlength="150"
            required
        >
        @error('name')
            <span class="form-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="category_id" class="form-label">Kategori</label>
        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">-- Pilih Kategori --</option>
            @foreach ($categories as $category)
                <option
                    value="{{ $category->id }}"
                    {{ (string) old('category_id', $product?->category_id) === (string) $category->id ? 'selected' : '' }}
                >
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')
            <span class="form-error">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="grid grid-2">
    <div class="form-group">
        <label for="sku" class="form-label">SKU (Opsional)</label>
        <input
            type="text"
            id="sku"
            name="sku"
            value="{{ old('sku', $product?->sku) }}"
            class="form-control @error('sku') is-invalid @enderror"
            maxlength="50"
        >
        @error('sku')
            <span class="form-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="unit" class="form-label">Satuan</label>
        <input
            type="text"
            id="unit"
            name="unit"
            value="{{ old('unit', $product?->unit ?? ($business->business_type === 'creative' ? 'paket' : 'pcs')) }}"
            class="form-control @error('unit') is-invalid @enderror"
            maxlength="30"
            required
        >
        @error('unit')
            <span class="form-error">{{ $message }}</span>
        @enderror
    </div>
</div>

<div class="form-group">
    <label for="description" class="form-label">Deskripsi</label>
    <textarea
        id="description"
        name="description"
        class="form-textarea @error('description') is-invalid @enderror"
    >{{ old('description', $product?->description) }}</textarea>
    @error('description')
        <span class="form-error">{{ $message }}</span>
    @enderror
</div>

<div class="grid grid-2">
    <div class="form-group">
        <label for="price" class="form-label">Harga Jual (Rp)</label>
        <input
            type="number"
            id="price"
            name="price"
            value="{{ old('price', $product?->price) }}"
            class="form-control @error('price') is-invalid @enderror"
            min="0"
            step="0.01"
            required
        >
        @error('price')
            <span class="form-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="cost_price" class="form-label">Harga Modal / HPP (Rp)</label>
        <input
            type="number"
            id="cost_price"
            name="cost_price"
            value="{{ old('cost_price', $product?->cost_price ?? 0) }}"
            class="form-control @error('cost_price') is-invalid @enderror"
            min="0"
            step="0.01"
        >
        @error('cost_price')
            <span class="form-error">{{ $message }}</span>
        @enderror
    </div>
</div>

@if ($business->business_type === 'product')
    <div class="grid grid-3">
        @if (! $product)
            <div class="form-group">
                <label for="initial_stock" class="form-label">Stok Awal</label>
                <input
                    type="number"
                    id="initial_stock"
                    name="initial_stock"
                    value="{{ old('initial_stock', 0) }}"
                    class="form-control @error('initial_stock') is-invalid @enderror"
                    min="0"
                    step="1"
                    required
                >
                @error('initial_stock')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>
        @endif

        <div class="form-group">
            <label for="min_stock" class="form-label">Batas Stok Minimum</label>
            <input
                type="number"
                id="min_stock"
                name="min_stock"
                value="{{ old('min_stock', $product?->inventory?->min_stock ?? 5) }}"
                class="form-control @error('min_stock') is-invalid @enderror"
                min="0"
                step="1"
                @required(! $product)
            >
            @error('min_stock')
                <span class="form-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="lead_time_days" class="form-label">Waktu Tunggu (Hari)</label>
            <input
                type="number"
                id="lead_time_days"
                name="lead_time_days"
                value="{{ old('lead_time_days', $product?->inventory?->lead_time_days ?? 3) }}"
                class="form-control @error('lead_time_days') is-invalid @enderror"
                min="0"
                step="1"
                @required(! $product)
            >
            @error('lead_time_days')
                <span class="form-error">{{ $message }}</span>
            @enderror
        </div>
    </div>
    @if ($product)
        <p class="form-help mb-md">Perubahan metadata stok tidak mengubah jumlah stok berjalan.</p>
    @endif
@endif

<div class="form-group">
    <label for="image" class="form-label">Foto Produk / Jasa (Opsional, JPG/PNG/WEBP maks. 2MB)</label>
    @if ($product?->image_path)
        <div class="flex-center mb-sm">
            <img src="{{ asset('storage/' . $product->image_path) }}" alt="Foto {{ $product->name }}" class="product-thumb">
            <span class="text-sm text-muted">Foto saat ini. Pilih file baru untuk menggantinya.</span>
        </div>
    @endif
    <input
        type="file"
        id="image"
        name="image"
        accept="image/jpeg,image/png,image/webp"
        class="form-control @error('image') is-invalid @enderror"
    >
    @error('image')
        <span class="form-error">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <input type="hidden" name="is_active" value="0">
    <label for="is_active" class="form-check">
        <input
            type="checkbox"
            id="is_active"
            name="is_active"
            value="1"
            {{ old('is_active', $product?->is_active ?? true) ? 'checked' : '' }}
        >
        <span>Tampilkan sebagai item aktif</span>
    </label>
</div>

<div class="flex-between flex-wrap mt-lg">
    <a href="{{ route('dashboard.products.index') }}" class="btn btn-secondary">Batal</a>
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
</div>
