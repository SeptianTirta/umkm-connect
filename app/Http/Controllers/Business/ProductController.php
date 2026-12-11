<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Http\Requests\Business\StoreProductRequest;
use App\Http\Requests\Business\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\Business\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);
        $business = $request->user()->currentBusiness();

        $products = Product::query()
            ->where('business_id', $business->id)
            ->with(['category', 'inventory'])
            ->orderByDesc('created_at')
            ->paginate(12);

        return view('business.products.index', compact('business', 'products'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Product::class);
        $business = $request->user()->currentBusiness();
        $categories = Category::query()
            ->where('type', $business->business_type)
            ->orderBy('name')
            ->get();

        return view('business.products.create', compact('business', 'categories'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);
        $business = $request->user()->currentBusiness();
        $data = $request->validated();
        unset($data['image']);

        $this->productService->create(
            $business,
            $request->user(),
            $data,
            $request->file('image')
        );

        return redirect()
            ->route('dashboard.products.index')
            ->with('success', 'Produk atau jasa berhasil ditambahkan.');
    }

    public function edit(Request $request, int $product): View
    {
        $business = $request->user()->currentBusiness();
        $product = $this->findAuthorizedProduct($business->id, $product, 'view');
        $categories = Category::query()
            ->where('type', $business->business_type)
            ->orderBy('name')
            ->get();

        return view('business.products.edit', compact('business', 'categories', 'product'));
    }

    public function update(UpdateProductRequest $request, int $product): RedirectResponse
    {
        $business = $request->user()->currentBusiness();
        $product = $this->findAuthorizedProduct($business->id, $product, 'update');
        $data = $request->validated();
        unset($data['image']);

        $this->productService->update($product, $data, $request->file('image'));

        return redirect()
            ->route('dashboard.products.index')
            ->with('success', 'Produk atau jasa berhasil diperbarui.');
    }

    public function destroy(Request $request, int $product): RedirectResponse
    {
        $business = $request->user()->currentBusiness();
        $product = $this->findAuthorizedProduct($business->id, $product, 'delete');
        $this->productService->delete($product);

        return redirect()
            ->route('dashboard.products.index')
            ->with('success', 'Produk atau jasa berhasil dihapus.');
    }

    private function findAuthorizedProduct(int $businessId, int $productId, string $ability): Product
    {
        $product = Product::query()
            ->where('business_id', $businessId)
            ->whereKey($productId)
            ->first();

        if ($product === null) {
            Gate::authorize($ability, new Product);
        }

        Gate::authorize($ability, $product);

        return $product;
    }
}
