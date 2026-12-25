<?php

namespace App\Modules\Akademik\Application\Services\Kurikulum;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmkCpl;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeProfilLulusan;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeSubCpmk;
use Illuminate\Support\Collection;

final class ObeHierarchyTreeBuilder
{
    /**
     * @return array<int, array<string, mixed>>|string
     */
    public function build(int|string $idKurikulum, bool $isJson = false): array|string
    {
        $tree = $this->buildHierarchy((int) $idKurikulum);

        if (! $isJson) {
            return $tree;
        }

        return (string) json_encode(
            $tree,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildHierarchy(int $idKurikulum): array
    {
        $profiles = $this->loadProfiles($idKurikulum);
        $cpmkMapByCplId = $this->loadCpmkMapByCplId($profiles, $idKurikulum);
        $subCpmkMapByCpmkCplId = $this->loadSubCpmkMapByCpmkCplId($cpmkMapByCplId);

        return $this->walkLevel(
            level: 'profil_lulusan',
            items: $profiles,
            context: [
                'cpmk_map_by_cpl_id' => $cpmkMapByCplId,
                'sub_cpmk_map_by_cpmk_cpl_id' => $subCpmkMapByCpmkCplId,
            ],
        );
    }

    private function loadProfiles(int $idKurikulum): Collection
    {
        return ObeProfilLulusan::query()
            ->where('id_kurikulum', $idKurikulum)
            ->where('is_active', true)
            ->orderBy('kode')
            ->orderBy('id')
            ->with([
                'obeProfilLulusanCpl' => function ($query) use ($idKurikulum): void {
                    $query
                        ->orderBy('id')
                        ->with([
                            'obeCpl' => function ($cplQuery) use ($idKurikulum): void {
                                $cplQuery
                                    ->where('id_kurikulum', $idKurikulum)
                                    ->where('is_active', true)
                                    ->orderBy('urutan')
                                    ->orderBy('kode')
                                    ->orderBy('id')
                                    ->with('obeKategori');
                            },
                        ]);
                },
            ])
            ->get();
    }

    /**
     * @param  Collection<int, ObeProfilLulusan>  $profiles
     * @return array<int|string, array<int, ObeCpmkCpl>>
     */
    private function loadCpmkMapByCplId(Collection $profiles, int $idKurikulum): array
    {
        $cplIds = $profiles
            ->flatMap(static fn (ObeProfilLulusan $profile) => $profile->obeProfilLulusanCpl->pluck('id_obe_cpl'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($cplIds === []) {
            return [];
        }

        return ObeCpmkCpl::query()
            ->whereIn('id_obe_cpl', $cplIds)
            ->whereHas('obeCpmk', static function ($query) use ($idKurikulum): void {
                $query
                    ->where('is_active', true)
                    ->whereHas('kurikulumMatkul', static function ($kurikulumMatkulQuery) use ($idKurikulum): void {
                        $kurikulumMatkulQuery
                            ->where('id_kurikulum', $idKurikulum)
                            ->whereHas('matkul', static function ($matkulQuery): void {
                                $matkulQuery->where('is_active', true);
                            });
                    });
            })
            ->with([
                'obeCpmk' => function ($query): void {
                    $query
                        ->where('is_active', true)
                        ->orderBy('urutan')
                        ->orderBy('kode')
                        ->orderBy('id')
                        ->with([
                            'kurikulumMatkul' => static function ($kurikulumMatkulQuery): void {
                                $kurikulumMatkulQuery->with([
                                    'matkul' => static function ($matkulQuery): void {
                                        $matkulQuery->where('is_active', true);
                                    },
                                ]);
                            },
                        ]);
                },
            ])
            ->orderBy('id')
            ->get()
            ->groupBy('id_obe_cpl')
            ->map(static fn (Collection $items): array => $items->values()->all())
            ->all();
    }

    /**
     * @param  array<int|string, array<int, ObeCpmkCpl>>  $cpmkMapByCplId
     * @return array<int|string, array<int, ObeSubCpmk>>
     */
    private function loadSubCpmkMapByCpmkCplId(array $cpmkMapByCplId): array
    {
        $cpmkCplIds = collect($cpmkMapByCplId)
            ->flatten(1)
            ->map(static fn (ObeCpmkCpl $cpmkCpl): int => (int) $cpmkCpl->getKey())
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($cpmkCplIds === []) {
            return [];
        }

        return ObeSubCpmk::query()
            ->whereIn('id_obe_cpmk_cpl', $cpmkCplIds)
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->groupBy('id_obe_cpmk_cpl')
            ->map(static fn (Collection $items): array => $items->values()->all())
            ->all();
    }

    /**
     * @param  iterable<mixed>  $items
     * @param  array<string, mixed>  $context
     * @return array<int, array<string, mixed>>
     */
    private function walkLevel(string $level, iterable $items, array $context): array
    {
        $nodes = [];

        foreach ($items as $item) {
            $node = $this->buildNode($level, $item, $context);

            if ($node === null) {
                continue;
            }

            $childrenLevel = $this->childLevel($level);
            $childrenItems = $this->childItems($level, $item, $context);

            $node['children'] = $childrenLevel === null
                ? []
                : $this->walkLevel($childrenLevel, $childrenItems, $context);

            $nodes[] = $node;
        }

        return array_values($nodes);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    private function buildNode(string $level, mixed $item, array $context): ?array
    {
        return match ($level) {
            'profil_lulusan' => $this->buildProfilNode($item),
            'kategori_obe' => $this->buildKategoriNode($item),
            'cpl_profil_lulusan' => $this->buildCplNode($item),
            'cpmk' => $this->buildCpmkNode($item),
            'sub_cpmk' => $this->buildSubCpmkNode($item),
            default => null,
        };
    }

    private function childLevel(string $level): ?string
    {
        return match ($level) {
            'profil_lulusan' => 'kategori_obe',
            'kategori_obe' => 'cpl_profil_lulusan',
            'cpl_profil_lulusan' => 'cpmk',
            'cpmk' => 'sub_cpmk',
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $context
     * @return iterable<mixed>
     */
    private function childItems(string $level, mixed $item, array $context): iterable
    {
        return match ($level) {
            'profil_lulusan' => $this->groupCplByCategory($item),
            'kategori_obe' => $item['profil_lulusan_cpl_items'] ?? [],
            'cpl_profil_lulusan' => $this->cpmkItemsForCpl($item, $context),
            'cpmk' => $this->subCpmkItemsForCpmkCpl($item, $context),
            default => [],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function buildProfilNode(ObeProfilLulusan $profile): array
    {
        return [
            'type' => 'profil_lulusan',
            'id' => $profile->getKey(),
            'kode' => $profile->kode,
            'profil_lulusan' => $profile->profil_lulusan,
            'deskripsi' => $profile->deskripsi,
            'label' => $profile->profil_lulusan,
        ];
    }

    /**
     * @param  array<string, mixed>  $group
     * @return array<string, mixed>
     */
    private function buildKategoriNode(array $group): array
    {
        return [
            'type' => 'kategori_obe',
            'id' => $group['id'] ?? null,
            'kode' => $group['kode'] ?? null,
            'kategori' => $group['kategori'] ?? null,
            'label' => $this->formatLabel([
                $group['kode'] ?? null,
                $group['kategori'] ?? null,
            ]),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildCplNode(mixed $profilLulusanCpl): ?array
    {
        $cpl = $profilLulusanCpl->obeCpl;

        if ($cpl === null) {
            return null;
        }

        return [
            'type' => 'cpl_profil_lulusan',
            'id' => $cpl->getKey(),
            'profil_lulusan_cpl_id' => $profilLulusanCpl->getKey(),
            'kode' => $cpl->kode,
            'deskripsi' => $cpl->deskripsi,
            'bobot_kontribusi' => $profilLulusanCpl->bobot_kontribusi,
            'label' => $this->formatLabel([
                $cpl->kode,
                $cpl->deskripsi,
            ]),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildCpmkNode(ObeCpmkCpl $cpmkCpl): ?array
    {
        $cpmk = $cpmkCpl->obeCpmk;
        $kurikulumMatkul = $cpmk?->kurikulumMatkul;
        $matkul = $kurikulumMatkul?->matkul;

        if ($cpmk === null || $kurikulumMatkul === null || $matkul === null) {
            return null;
        }

        return [
            'type' => 'cpmk',
            'id' => $cpmk->getKey(),
            'id_obe_cpmk' => $cpmk->getKey(),
            'cpmk_cpl_id' => $cpmkCpl->getKey(),
            'kode' => $cpmk->kode,
            'deskripsi' => $cpmk->deskripsi,
            'indikator' => $cpmk->indikator,
            'is_active' => $cpmk->is_active,
            'bobot_kontribusi' => $cpmkCpl->bobot_kontribusi,
            'matkul' => [
                'id' => $matkul->getKey(),
                'kode' => $matkul->kode,
                'nama_matkul_ind' => $matkul->nama_matkul_ind,
                'is_active' => $matkul->is_active,
            ],
            'tag' => $this->formatLabel([
                $matkul->kode,
                $matkul->nama_matkul_ind,
            ]),
            'label' => $this->formatLabel([
                $cpmk->kode,
                $cpmk->deskripsi,
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSubCpmkNode(ObeSubCpmk $subCpmk): array
    {
        return [
            'type' => 'sub_cpmk',
            'id' => $subCpmk->getKey(),
            'id_obe_cpmk_cpl' => $subCpmk->id_obe_cpmk_cpl,
            'kode' => $subCpmk->kode,
            'deskripsi' => $subCpmk->deskripsi,
            'indikator' => $subCpmk->indikator,
            'bobot_cpmk' => $subCpmk->bobot_cpmk,
            'is_active' => $subCpmk->is_active,
            'label' => $this->formatLabel([
                $subCpmk->kode,
                $subCpmk->deskripsi,
            ]),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function groupCplByCategory(ObeProfilLulusan $profile): array
    {
        return $profile->obeProfilLulusanCpl
            ->filter(static fn ($profilLulusanCpl): bool => $profilLulusanCpl->obeCpl !== null)
            ->groupBy(static fn ($profilLulusanCpl): string|int => $profilLulusanCpl->obeCpl->obeKategori?->getKey() ?? 'uncategorized')
            ->map(static function (Collection $items): array {
                $first = $items->first();
                $category = $first?->obeCpl?->obeKategori;

                return [
                    'id' => $category?->getKey(),
                    'kode' => $category?->kode,
                    'kategori' => $category?->kategori,
                    'profil_lulusan_cpl_items' => $items->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<int, ObeCpmkCpl>
     */
    private function cpmkItemsForCpl(mixed $profilLulusanCpl, array $context): array
    {
        $cplId = $profilLulusanCpl->obeCpl?->getKey();

        if ($cplId === null) {
            return [];
        }

        /** @var array<int|string, array<int, ObeCpmkCpl>> $cpmkMapByCplId */
        $cpmkMapByCplId = $context['cpmk_map_by_cpl_id'] ?? [];

        return $cpmkMapByCplId[$cplId] ?? [];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<int, ObeSubCpmk>
     */
    private function subCpmkItemsForCpmkCpl(ObeCpmkCpl $cpmkCpl, array $context): array
    {
        /** @var array<int|string, array<int, ObeSubCpmk>> $subCpmkMapByCpmkCplId */
        $subCpmkMapByCpmkCplId = $context['sub_cpmk_map_by_cpmk_cpl_id'] ?? [];

        return $subCpmkMapByCpmkCplId[$cpmkCpl->getKey()] ?? [];
    }

    /**
     * @param  array<int, string|null>  $parts
     */
    private function formatLabel(array $parts): string
    {
        return implode(' - ', array_values(array_filter(
            array_map(static fn (?string $value): ?string => $value !== null ? trim($value) : null, $parts),
            static fn (?string $value): bool => $value !== null && $value !== ''
        )));
    }
}
