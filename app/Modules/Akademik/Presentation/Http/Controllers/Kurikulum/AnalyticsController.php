<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kurikulum;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Queries\Kurikulum\GetKurikulumAnalyticsOverviewQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwKurikulumObe;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\KurikulumAnalyticsOverviewRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\KurikulumAnalyticsOverviewResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class AnalyticsController extends ApiController
{
    public function overview(
        KurikulumAnalyticsOverviewRequest $request,
        GetKurikulumAnalyticsOverviewQuery $query,
    ): JsonResponse {
        Gate::authorize('summaryObe', VwKurikulumObe::class);

        return $this->success(
            KurikulumAnalyticsOverviewResource::make(
                $query->execute($request->toFilters()),
            )->resolve($request),
            'Kurikulum analytics overview retrieved successfully.',
            meta: ['generated_at' => now()->toIso8601String()],
        );
    }
}
