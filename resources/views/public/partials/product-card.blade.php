<article class="product-card">
    <a class="product-card-image" href="{{ route('marketplace.item.show', ['business' => $product->business->slug, 'productSlug' => $product->slug]) }}">
        @if ($product->image_path)
            <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}">
        @else
            <span class="product-image-placeholder" aria-hidden="true">
                <svg class="icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                    <path d="M21 8l-9-5-9 5v8l9 5 9-5V8z" />
                    <path d="M3 8l9 5 9-5M12 13v8" />
                </svg>
                <span>UMKM CONNECT</span>
            </span>
        @endif
    </a>
    <div class="product-card-body">
        <div class="flex-between flex-wrap">
            <x-status-badge :status="$product->item_type" />
            <span class="badge badge-success">Terverifikasi</span>
        </div>
        <h3 class="product-card-title">
            <a href="{{ route('marketplace.item.show', ['business' => $product->business->slug, 'productSlug' => $product->slug]) }}">{{ $product->name }}</a>
        </h3>
        <p class="product-card-meta">
            <a href="{{ route('marketplace.store.show', $product->business->slug) }}">{{ $product->business->name }}</a>
            @if ($product->business->city)
                &middot; {{ $product->business->city }}
            @endif
        </p>
        <p class="product-card-price">Rp {{ number_format((float) $product->price, 0, ',', '.') }} <span>/ {{ $product->unit }}</span></p>
        <div class="product-card-footer">
            @if ($product->item_type === 'physical')
                @if (($product->inventory?->current_stock ?? 0) > 0)
                    <span class="text-xs text-success font-semibold">Stok {{ $product->inventory->current_stock }}</span>
                @else
                    <span class="text-xs text-danger font-semibold">Stok habis</span>
                @endif
            @else
                <span class="text-xs text-muted font-semibold">Layanan siap pesan</span>
            @endif
            <a class="btn btn-outline btn-sm" href="{{ route('marketplace.item.show', ['business' => $product->business->slug, 'productSlug' => $product->slug]) }}">
                Detail
            </a>
        </div>
    </div>
</article>
