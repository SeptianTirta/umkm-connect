<div class="card mb-md" data-po-item-row>
    <div class="card-body">
        <div class="grid grid-3">
            <div class="form-group">
                <label for="items-{{ $index }}-product_id" class="form-label">Produk Fisik</label>
                <select
                    id="items-{{ $index }}-product_id"
                    name="items[{{ $index }}][product_id]"
                    class="form-select"
                    data-po-product
                    required
                >
                    <option value="">-- Pilih Produk --</option>
                    @foreach ($products as $product)
                        <option
                            value="{{ $product->id }}"
                            data-unit-cost="{{ number_format((float) $product->cost_price, 2, '.', '') }}"
                            {{ (string) ($item['product_id'] ?? '') === (string) $product->id ? 'selected' : '' }}
                        >
                            {{ $product->name }}{{ $product->sku ? ' — ' . $product->sku : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="items-{{ $index }}-qty" class="form-label">Jumlah</label>
                <input
                    type="number"
                    id="items-{{ $index }}-qty"
                    name="items[{{ $index }}][qty]"
                    value="{{ $item['qty'] ?? 1 }}"
                    class="form-control"
                    min="1"
                    step="1"
                    data-po-qty
                    required
                >
            </div>

            <div class="form-group">
                <label for="items-{{ $index }}-unit_cost" class="form-label">Biaya per Unit (Rp)</label>
                <input
                    type="number"
                    id="items-{{ $index }}-unit_cost"
                    name="items[{{ $index }}][unit_cost]"
                    value="{{ $item['unit_cost'] ?? '' }}"
                    class="form-control"
                    min="0"
                    step="0.01"
                    data-po-unit-cost
                    required
                >
            </div>
        </div>

        <div class="flex-between flex-wrap">
            <span class="text-sm text-muted">Subtotal item: <strong data-po-subtotal>Rp 0</strong></span>
            <button type="button" class="btn btn-danger btn-sm" data-remove-po-item>Hapus Item</button>
        </div>
    </div>
</div>
