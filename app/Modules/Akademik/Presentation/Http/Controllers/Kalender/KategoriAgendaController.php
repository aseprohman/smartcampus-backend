<?php

namespace App\Modules\Akademik\Presentation\Http\Controllers\Kalender;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\Akademik\Application\Queries\Master\GetMKategoriAgendaListQuery;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MKategoriAgenda;
use App\Modules\Akademik\Presentation\Http\Requests\Master\IndexMKategoriAgendaRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Master\MKategoriAgendaResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class KategoriAgendaController extends ApiController
{
    public function index(IndexMKategoriAgendaRequest $request, GetMKategoriAgendaListQuery $query): JsonResponse
    {
        Gate::authorize('viewAny', MKategoriAgenda::class);
        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (MKategoriAgenda $model): array => MKategoriAgendaResource::make($model)->resolve($request),
            $paginator->items(),
        ));
    }
}
