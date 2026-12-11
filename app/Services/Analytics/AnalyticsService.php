<?php

namespace App\Services\Analytics;

use App\Models\Business;
use App\Models\Category;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\Finance\FinanceService;
use Carbon\CarbonImmutable;

class AnalyticsService
{
    public function __construct(
        private readonly FinanceService $financeService
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getBusinessDashboardMetrics(Business $business): array
    {
        $businessId = $business->id;
        $financeSummary = $this->financeService->getSummary($business);
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $monthlyIncome = (float) FinancialTransaction::query()
            ->where('business_id', $businessId)
            ->where('type', 'income')
            ->whereDate('transaction_date', '>=', $monthStart)
            ->whereDate('transaction_date', '<=', $monthEnd)
            ->sum('amount');

        $lowStockProducts = Product::query()
            ->where('business_id', $businessId)
            ->where('item_type', 'physical')
            ->whereHas('inventory', fn ($query) => $query
                ->where('business_id', $businessId)
                ->whereColumn('current_stock', '<=', 'min_stock'))
            ->with(['inventory' => fn ($query) => $query->where('business_id', $businessId)])
            ->orderBy('name')
            ->get();

        $recentOrders = Order::query()
            ->where('business_id', $businessId)
            ->where(function ($query): void {
                $query->whereIn('status', ['paid', 'processing', 'ready'])
                    ->orWhere(function ($pendingQuery): void {
                        $pendingQuery->where('status', 'pending_payment')
                            ->whereHas('payment', fn ($paymentQuery) => $paymentQuery->where('status', 'proof_submitted'));
                    });
            })
            ->with(['customer', 'payment'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $bestSellingItems = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.business_id', $businessId)
            ->where('orders.status', 'completed')
            ->where('products.business_id', $businessId)
            ->select([
                'products.id as product_id',
                'products.name as product_name',
                'products.item_type',
                'products.unit',
            ])
            ->selectRaw('SUM(order_items.qty) as total_qty')
            ->selectRaw('SUM(order_items.subtotal) as total_revenue')
            ->groupBy('products.id', 'products.name', 'products.item_type', 'products.unit')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        $today = CarbonImmutable::today();
        $firstTrendDay = $today->subDays(6);
        $dailySales = Order::query()
            ->where('business_id', $businessId)
            ->where('status', 'completed')
            ->whereDate('updated_at', '>=', $firstTrendDay->toDateString())
            ->whereDate('updated_at', '<=', $today->toDateString())
            ->selectRaw('DATE(updated_at) as sales_date, COUNT(*) as completed_orders_count, COALESCE(SUM(total_amount), 0) as revenue')
            ->groupBy('sales_date')
            ->get()
            ->keyBy('sales_date');

        $salesTrend = collect(range(0, 6))
            ->map(function (int $offset) use ($firstTrendDay, $dailySales): array {
                $date = $firstTrendDay->addDays($offset);
                $daily = $dailySales->get($date->toDateString());

                return [
                    'date' => $date->toDateString(),
                    'label' => $date->format('D d M'),
                    'completed_orders_count' => (int) ($daily?->completed_orders_count ?? 0),
                    'revenue' => (float) ($daily?->revenue ?? 0),
                ];
            })
            ->values();

        $activeOrdersCount = Order::query()
            ->where('business_id', $businessId)
            ->whereIn('status', ['paid', 'processing', 'ready'])
            ->count();

        return [
            'monthly_income' => $monthlyIncome,
            'total_income' => $financeSummary['total_income'],
            'total_expense' => $financeSummary['total_expense'],
            'net_cash_flow' => $financeSummary['net_cash_flow'],
            'active_orders_count' => $activeOrdersCount,
            'pending_verification_count' => Order::query()
                ->where('business_id', $businessId)
                ->where('status', 'pending_payment')
                ->whereHas('payment', fn ($query) => $query->where('status', 'proof_submitted'))
                ->count(),
            'completed_orders_count' => Order::query()
                ->where('business_id', $businessId)
                ->where('status', 'completed')
                ->count(),
            'active_products_count' => Product::query()
                ->where('business_id', $businessId)
                ->where('is_active', true)
                ->count(),
            'low_stock_count' => $lowStockProducts->count(),
            'recent_orders' => $recentOrders,
            'low_stock_products' => $lowStockProducts,
            'best_selling_items' => $bestSellingItems,
            'sales_trend' => $salesTrend,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getRegionalAnalytics(?string $city = null, ?string $categorySlug = null): array
    {
        $businesses = Business::query()
            ->where('verification_status', 'approved')
            ->when($city, fn ($query) => $query->where('city', $city))
            ->when($categorySlug, fn ($query) => $query->whereHas(
                'category',
                fn ($categoryQuery) => $categoryQuery->where('slug', $categorySlug)
            ))
            ->with('category:id,name,slug,type')
            ->withCount([
                'products as active_items_count' => fn ($query) => $query->where('is_active', true),
                'orders as completed_transactions_count' => fn ($query) => $query->where('status', 'completed'),
            ])
            ->withSum(
                ['orders as completed_gmv' => fn ($query) => $query->where('status', 'completed')],
                'total_amount'
            )
            ->orderBy('city')
            ->orderBy('name')
            ->get(['id', 'category_id', 'city', 'name']);

        $cityDistribution = $businesses
            ->groupBy('city')
            ->map(function ($cityBusinesses, string $cityName): array {
                return [
                    'city' => $cityName,
                    'verified_businesses_count' => $cityBusinesses->count(),
                    'active_items_count' => (int) $cityBusinesses->sum('active_items_count'),
                    'completed_transactions_count' => (int) $cityBusinesses->sum('completed_transactions_count'),
                    'completed_gmv' => (float) $cityBusinesses->sum(fn ($business) => $business->completed_gmv ?? 0),
                ];
            })
            ->sortByDesc('completed_gmv')
            ->values();

        $maxCityBusinesses = (int) ($cityDistribution->max('verified_businesses_count') ?? 0);
        $cityDistribution = $cityDistribution->map(function (array $citySummary) use ($maxCityBusinesses): array {
            $citySummary['distribution_level'] = $maxCityBusinesses > 0
                ? max(1, min(5, (int) ceil($citySummary['verified_businesses_count'] / $maxCityBusinesses * 5)))
                : 0;

            return $citySummary;
        });

        $categoryDistribution = $businesses
            ->groupBy('category_id')
            ->map(function ($categoryBusinesses): ?array {
                $category = $categoryBusinesses->first()->category;
                if ($category === null) {
                    return null;
                }

                return [
                    'category_name' => $category->name,
                    'category_slug' => $category->slug,
                    'verified_businesses_count' => $categoryBusinesses->count(),
                    'active_items_count' => (int) $categoryBusinesses->sum('active_items_count'),
                    'completed_transactions_count' => (int) $categoryBusinesses->sum('completed_transactions_count'),
                    'completed_gmv' => (float) $categoryBusinesses->sum(fn ($business) => $business->completed_gmv ?? 0),
                ];
            })
            ->filter()
            ->sortByDesc('completed_gmv')
            ->values();

        $maxCategoryBusinesses = (int) ($categoryDistribution->max('verified_businesses_count') ?? 0);
        $categoryDistribution = $categoryDistribution->map(function (array $categorySummary) use ($maxCategoryBusinesses): array {
            $categorySummary['distribution_level'] = $maxCategoryBusinesses > 0
                ? max(1, min(5, (int) ceil($categorySummary['verified_businesses_count'] / $maxCategoryBusinesses * 5)))
                : 0;

            return $categorySummary;
        });

        $approvedBusinesses = Business::query()->where('verification_status', 'approved');
        $cities = (clone $approvedBusinesses)
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');
        $categories = Category::query()
            ->whereHas('businesses', fn ($query) => $query->where('verification_status', 'approved'))
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'type']);

        return [
            'verified_businesses_count' => $businesses->count(),
            'active_items_count' => (int) $businesses->sum('active_items_count'),
            'completed_transactions_count' => (int) $businesses->sum('completed_transactions_count'),
            'regional_gmv' => (float) $businesses->sum(fn ($business) => $business->completed_gmv ?? 0),
            'city_distribution' => $cityDistribution->all(),
            'category_distribution' => $categoryDistribution->all(),
            'cities' => $cities,
            'categories' => $categories,
            'filters' => [
                'city' => $city,
                'category' => $categorySlug,
            ],
        ];
    }
}
