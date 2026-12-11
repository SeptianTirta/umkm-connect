<article class="product-card">
    <a class="product-card-image" href="{{ route('marketplace.item.show', ['business' => $product->business->slug, 'productSlug' => $product->slug]) }}">
        @if ($product->image_path)
            <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}">
        @else
            <span class="product-image-placeholder" aria-hidden="true">UMKM CONNECT</span>
        @endif
    </a>
    <div class="product-card-body">
        <div class="flex-between">
            <x-status-badge :status="$product->item_type" />
            @if ($product->item_type === 'physical')
                @if (($product->inventory?->current_stock ?? 0) > 0)
                    <span class="text-muted">Stok {{ $product->inventory->current_stock }}</span>
                @else
                    <span class="text-danger">Stok habis</span>
                @endif
            @endif
        </div>
        <h3 class="product-card-title">
            <a href="{{ route('marketplace.item.show', ['business' => $product->business->slug, 'productSlug' => $product->slug]) }}">{{ $product->name }}</a>
        </h3>
        <p class="product-card-meta">
            <a href="{{ route('marketplace.store.show', $product->business->slug) }}">{{ $product->business->name }}</a>
        </p>
        <p class="product-card-price">Rp {{ number_format((float) $product->price, 0, ',', '.') }} <span>/ {{ $product->unit }}</span></p>
    </div>
</article>
