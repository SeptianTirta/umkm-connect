<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\MarketplaceCatalogRequest;
use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function home(): View
    {
        $visibleProducts = $this->visibleProducts();

        return view('public.home', [
            'businessCount' => Business::query()->where('verification_status', 'approved')->count(),
            'physicalCount' => (clone $visibleProducts)->where('item_type', 'physical')->count(),
            'creativeCount' => (clone $visibleProducts)->where('item_type', 'creative_service')->count(),
            'categories' => Category::query()->whereIn('type', ['product', 'creative'])->orderBy('name')->get(),
            'cities' => $this->availableRegions('city'),
            'districts' => $this->availableRegions('district'),
            'featuredProducts' => (clone $visibleProducts)
                ->where('item_type', 'physical')
                ->with(['business', 'category', 'inventory'])
                ->latest()
                ->take(4)
                ->get(),
            'creativeServices' => (clone $visibleProducts)
                ->where('item_type', 'creative_service')
                ->with(['business', 'category', 'inventory'])
                ->latest()
                ->take(4)
                ->get(),
            'recentBusinesses' => Business::query()
                ->where('verification_status', 'approved')
                ->with(['category'])
                ->latest()
                ->take(4)
                ->get(),
        ]);
    }

    public function catalog(MarketplaceCatalogRequest $request): View
    {
        $filters = $request->validated();
        foreach (['q', 'city'] as $filter) {
            if (isset($filters[$filter])) {
                $filters[$filter] = trim($filters[$filter]);
                if ($filters[$filter] === '') {
                    unset($filters[$filter]);
                }
            }
        }

        $products = $this->applyFilters($this->visibleProducts()->with(['business', 'category', 'inventory']), $filters)
            ->paginate(12)
            ->withQueryString();

        return view('public.catalog', [
            'products' => $products,
            'categories' => Category::query()->whereIn('type', ['product', 'creative'])->orderBy('name')->get(),
            'cities' => $this->availableRegions('city'),
            'districts' => $this->availableRegions('district'),
            'filters' => $filters,
        ]);
    }

    public function creativeServices(MarketplaceCatalogRequest $request): View
    {
        $filters = $request->validated();
        $filters['type'] = 'creative_service';
        $products = $this->applyFilters($this->visibleProducts()->with(['business', 'category', 'inventory']), $filters)
            ->paginate(12)
            ->withQueryString();

        return view('public.creative-services', [
            'products' => $products,
            'categories' => Category::query()->where('type', 'creative')->orderBy('name')->get(),
            'cities' => $this->availableRegions('city'),
            'districts' => $this->availableRegions('district'),
            'filters' => $filters,
        ]);
    }

    public function showItem(Business $business, string $productSlug): View
    {
        abort_unless($business->verification_status === 'approved', 404);

        $product = $this->visibleProducts()
            ->where('business_id', $business->id)
            ->where('slug', $productSlug)
            ->with(['business.user', 'category', 'inventory'])
            ->firstOrFail();

        $otherItems = $this->visibleProducts()
            ->where('business_id', $business->id)
            ->where('id', '!=', $product->id)
            ->with(['business', 'category', 'inventory'])
            ->latest()
            ->take(4)
            ->get();

        return view('public.item-show', [
            'business' => $business->loadMissing(['user', 'category']),
            'product' => $product,
            'otherItems' => $otherItems,
        ]);
    }

    public function showStore(Request $request, Business $business): View
    {
        abort_unless($business->verification_status === 'approved', 404);

        $products = $this->visibleProducts()
            ->where('business_id', $business->id)
            ->with(['business', 'category', 'inventory'])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('public.store-show', [
            'business' => $business->loadMissing(['user', 'category']),
            'products' => $products,
        ]);
    }

    /**
     * @return Builder<Product>
     */
    private function visibleProducts(): Builder
    {
        return Product::query()
            ->where('is_active', true)
            ->whereHas('business', fn (Builder $business) => $business->where('verification_status', 'approved'));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Product>
     */
    private function applyFilters(Builder $products, array $filters): Builder
    {
        if (! empty($filters['q'])) {
            $searchTerm = mb_strtolower($filters['q'], 'UTF-8');
            $searchPattern = '%'.$searchTerm.'%';
            $products->where(function (Builder $query) use ($searchPattern): void {
                $query->whereRaw('LOWER(products.name) LIKE ?', [$searchPattern])
                    ->orWhereRaw('LOWER(products.description) LIKE ?', [$searchPattern])
                    ->orWhereHas('business', fn (Builder $business) => $business
                        ->where('verification_status', 'approved')
                        ->whereRaw('LOWER(businesses.name) LIKE ?', [$searchPattern]));
            });
        }

        if (! empty($filters['type'])) {
            $products->where('item_type', $filters['type']);
        }

        if (! empty($filters['category'])) {
            $products->whereHas('category', fn (Builder $category) => $category->where('slug', $filters['category']));
        }

        if (! empty($filters['city']) || ! empty($filters['district'])) {
            $products->whereHas('business', function (Builder $business) use ($filters): void {
                if (! empty($filters['city'])) {
                    $cityPattern = '%'.mb_strtolower($filters['city'], 'UTF-8').'%';
                    $business->whereRaw('LOWER(businesses.city) LIKE ?', [$cityPattern]);
                }

                if (! empty($filters['district'])) {
                    $districtPattern = '%'.mb_strtolower($filters['district'], 'UTF-8').'%';
                    $business->whereRaw('LOWER(businesses.district) LIKE ?', [$districtPattern]);
                }
            });
        }

        return match ($filters['sort'] ?? 'latest') {
            'price_asc' => $products->orderBy('price')->orderByDesc('created_at'),
            'price_desc' => $products->orderByDesc('price')->orderByDesc('created_at'),
            default => $products->latest(),
        };
    }

    /**
     * @return array<int, string>
     */
    private function availableRegions(string $column): array
    {
        return Business::query()
            ->where('verification_status', 'approved')
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->all();
    }
}
