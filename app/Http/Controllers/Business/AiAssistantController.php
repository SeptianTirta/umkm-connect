<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Http\Requests\Analytics\AiAssistantIndexRequest;
use App\Models\AiRecommendation;
use App\Models\Business;
use App\Services\AI\BusinessAssistantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AiAssistantController extends Controller
{
    public function index(AiAssistantIndexRequest $request): View
    {
        $business = $request->user()->currentBusiness();
        abort_if($business === null, 403);
        $filters = $request->validated();
        $businessId = $business->id;

        $recommendations = AiRecommendation::query()
            ->where('business_id', $businessId)
            ->where('is_dismissed', false)
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('recommendation_type', $type))
            ->with(['product' => fn ($query) => $query->where('business_id', $businessId)])
            ->orderByDesc('generated_at')
            ->paginate(12)
            ->withQueryString();

        foreach ($recommendations as $recommendation) {
            Gate::authorize('view', $recommendation);
        }

        $recommendationCounts = AiRecommendation::query()
            ->where('business_id', $businessId)
            ->where('is_dismissed', false)
            ->selectRaw('recommendation_type, COUNT(*) as recommendation_count')
            ->groupBy('recommendation_type')
            ->pluck('recommendation_count', 'recommendation_type');

        return view('business.ai.index', compact(
            'business',
            'filters',
            'recommendationCounts',
            'recommendations'
        ));
    }

    public function generate(Request $request, BusinessAssistantService $assistantService): RedirectResponse
    {
        $business = $request->user()->currentBusiness();
        abort_if($business === null, 403);

        $assistantService->generateForBusiness($business);

        return redirect()
            ->route('dashboard.ai.index')
            ->with('success', 'Analisis usaha berhasil diperbarui berdasarkan data terbaru.');
    }

    public function dismiss(
        AiRecommendation $recommendation,
        BusinessAssistantService $assistantService
    ): RedirectResponse {
        Gate::authorize('dismiss', $recommendation);
        $assistantService->dismiss($recommendation);

        return redirect()
            ->route('dashboard.ai.index')
            ->with('success', 'Rekomendasi berhasil ditandai selesai.');
    }
}
