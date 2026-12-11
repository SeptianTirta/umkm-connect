<?php

namespace App\Services\AI;

use App\Models\AiRecommendation;
use App\Models\Business;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class BusinessAssistantService
{
    /**
     * Generate fresh, explainable recommendations using only this business's history.
     *
     * @return Collection<int, AiRecommendation>
     */
    public function generateForBusiness(Business $business): Collection
    {
        return DB::transaction(function () use ($business): Collection {
            $businessId = $business->id;

            Business::query()->lockForUpdate()->findOrFail($businessId);

            AiRecommendation::query()
                ->where('business_id', $businessId)
                ->where('is_dismissed', false)
                ->delete();

            $products = Product::query()
                ->where('business_id', $businessId)
                ->where('is_active', true)
                ->with(['inventory' => fn ($query) => $query->where('business_id', $businessId)])
                ->orderBy('id')
                ->get();

            $recommendations = new Collection;
            $productIds = $products->modelKeys();
            $sales14Days = collect();
            $sales30Days = collect();

            if ($productIds !== []) {
                $sales14Days = StockMovement::query()
                    ->where('business_id', $businessId)
                    ->whereIn('product_id', $productIds)
                    ->where('type', 'sale_out')
                    ->where('created_at', '>=', now()->subDays(14))
                    ->select('product_id')
                    ->selectRaw('COALESCE(SUM(ABS(qty_change)), 0) as units_sold')
                    ->groupBy('product_id')
                    ->get()
                    ->keyBy('product_id');

                $sales30Days = DB::table('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->join('products', 'products.id', '=', 'order_items.product_id')
                    ->where('orders.business_id', $businessId)
                    ->where('orders.status', 'completed')
                    ->where('orders.updated_at', '>=', now()->subDays(30))
                    ->where('products.business_id', $businessId)
                    ->whereIn('products.id', $productIds)
                    ->select('order_items.product_id')
                    ->selectRaw('COALESCE(SUM(order_items.qty), 0) as units_sold')
                    ->selectRaw('COUNT(DISTINCT orders.id) as completed_orders')
                    ->groupBy('order_items.product_id')
                    ->get()
                    ->keyBy('product_id');
            }

            $creativePartners = Business::query()
                ->where('verification_status', 'approved')
                ->where('business_type', 'creative')
                ->where('id', '!=', $businessId)
                ->whereHas('products', fn ($query) => $query
                    ->where('is_active', true)
                    ->where('item_type', 'creative_service'))
                ->orderBy('name')
                ->limit(3)
                ->pluck('name')
                ->all();

            foreach ($products as $product) {
                $price = (float) $product->price;
                $costPrice = (float) $product->cost_price;
                $marginPercent = $price > 0
                    ? (($price - $costPrice) / $price) * 100
                    : ($costPrice > 0 ? -100 : 0);

                if ($price <= $costPrice || $marginPercent < 15) {
                    $recommendations->push($this->storeRecommendation(
                        $businessId,
                        $product->id,
                        'pricing_alert',
                        'Tinjau harga '.$product->name,
                        sprintf(
                            'Margin kotor item ini %.1f%%. Pertimbangkan meninjau harga jual atau biaya bahan agar penjualan tetap menguntungkan.',
                            $marginPercent
                        ),
                        [
                            'price' => $price,
                            'cost_price' => $costPrice,
                            'margin_percent' => round($marginPercent, 2),
                        ]
                    ));
                }

                if ($product->item_type === 'physical' && $product->inventory !== null) {
                    $inventory = $product->inventory;
                    $unitsSold = (int) ($sales14Days->get($product->id)?->units_sold ?? 0);
                    $averageDailySales = $unitsSold / 14;
                    $stockDaysRemaining = $averageDailySales > 0
                        ? $inventory->current_stock / $averageDailySales
                        : null;
                    $stockRunsOutBeforeLeadTime = $stockDaysRemaining !== null
                        && $stockDaysRemaining < $inventory->lead_time_days;

                    if ($inventory->current_stock <= $inventory->min_stock || $stockRunsOutBeforeLeadTime) {
                        $recommendedOrderQty = max(
                            0,
                            (int) ceil(
                                ($averageDailySales * $inventory->lead_time_days)
                                + $inventory->min_stock
                                - $inventory->current_stock
                            )
                        );

                        $recommendations->push($this->storeRecommendation(
                            $businessId,
                            $product->id,
                            'restock',
                            'Periksa stok '.$product->name,
                            $stockRunsOutBeforeLeadTime
                                ? 'Perkiraan stok dapat habis sebelum waktu tunggu pemasok terpenuhi.'
                                : 'Stok saat ini sudah mencapai atau berada di bawah batas minimum.',
                            [
                                'current_stock' => $inventory->current_stock,
                                'min_stock' => $inventory->min_stock,
                                'lead_time_days' => $inventory->lead_time_days,
                                'recommended_order_qty' => $recommendedOrderQty,
                                'average_daily_sales' => round($averageDailySales, 2),
                                'stock_days_remaining' => $stockDaysRemaining === null
                                    ? null
                                    : round($stockDaysRemaining, 1),
                            ]
                        ));
                    }
                }

                $sales = $sales30Days->get($product->id);
                $unitsSold30Days = (int) ($sales?->units_sold ?? 0);
                $completedOrders30Days = (int) ($sales?->completed_orders ?? 0);

                if ($unitsSold30Days <= 2) {
                    $collaborationAdvice = $creativePartners === []
                        ? 'Coba buat promosi sederhana dan konten visual; belum ada Mitra Kreatif terverifikasi dengan layanan aktif untuk diajak berkolaborasi.'
                        : 'Coba jalankan promosi produk dan kolaborasi konten visual bersama Mitra Kreatif terverifikasi.';

                    $recommendations->push($this->storeRecommendation(
                        $businessId,
                        $product->id,
                        'promotion_creative',
                        'Tingkatkan promosi '.$product->name,
                        $collaborationAdvice,
                        [
                            'units_sold_30_days' => $unitsSold30Days,
                            'completed_orders_30_days' => $completedOrders30Days,
                            'suggested_action' => $creativePartners === []
                                ? 'Buat kampanye promosi dengan foto atau video produk.'
                                : 'Buat kampanye konten visual bersama mitra kreatif.',
                            'verified_creative_partners' => $creativePartners,
                        ]
                    ));
                }
            }

            $periodStart = now()->startOfDay()->subDays(30);
            $periodEnd = now()->startOfDay()->subDays(7)->endOfDay();
            $historicalOrders = Order::query()
                ->where('business_id', $businessId)
                ->where('status', 'completed')
                ->whereBetween('updated_at', [$periodStart, $periodEnd])
                ->get(['total_amount']);
            $historicalRevenue = (float) $historicalOrders->sum('total_amount');
            $completedOrders = $historicalOrders->count();

            if ($completedOrders > 0) {
                $projectedRevenue = ($historicalRevenue / 24) * 7;
                $forecastBasis = 'historical_average';
            } else {
                $averageItemPrice = (float) $products->avg(fn (Product $product): float => (float) $product->price);
                $projectedRevenue = $averageItemPrice * 7;
                $forecastBasis = 'initial_target';
            }

            $recommendations->push($this->storeRecommendation(
                $businessId,
                null,
                'sales_forecast',
                'Proyeksi penjualan 7 hari',
                $completedOrders > 0
                    ? 'Proyeksi dihitung dari rata-rata omzet pesanan selesai pada periode 7–30 hari terakhir.'
                    : 'Belum ada riwayat pesanan pada periode analisis. Angka ini merupakan target awal berdasarkan nilai rata-rata item aktif.',
                [
                    'historical_revenue' => round($historicalRevenue, 2),
                    'projected_7d_revenue' => round($projectedRevenue, 2),
                    'completed_orders' => $completedOrders,
                    'forecast_basis' => $forecastBasis,
                ]
            ));

            return $recommendations;
        });
    }

    public function dismiss(AiRecommendation $recommendation): AiRecommendation
    {
        $recommendation->is_dismissed = true;
        $recommendation->save();

        return $recommendation;
    }

    /**
     * @param  array<string, mixed>  $metrics
     */
    private function storeRecommendation(
        int $businessId,
        ?int $productId,
        string $type,
        string $title,
        string $summary,
        array $metrics
    ): AiRecommendation {
        return AiRecommendation::create([
            'business_id' => $businessId,
            'product_id' => $productId,
            'recommendation_type' => $type,
            'title' => $title,
            'summary' => $summary,
            'metrics_json' => $metrics,
            'is_dismissed' => false,
            'generated_at' => now(),
        ]);
    }
}
