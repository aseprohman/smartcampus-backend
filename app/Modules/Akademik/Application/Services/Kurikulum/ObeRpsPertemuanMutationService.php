<?php

namespace App\Modules\Akademik\Application\Services\Kurikulum;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRpsPertemuan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class ObeRpsPertemuanMutationService
{
    private const MODEL_CLASS = ObeRpsPertemuan::class;
    private const FILLABLE_FIELDS = ['id_obe_rps', 'minggu_ke', 'materi', 'metode', 'aktivitas', 'estimasi_waktu', 'is_assesment', 'id_obe_metode_assesment', 'is_group_based', 'is_rubric_based'];

    /**
     * @param array<string, mixed> $attributes
     */
    public function makeFilled(array $attributes): ObeRpsPertemuan
    {
        $model = $this->makeModel();

        $this->fill($model, $attributes);

        return $model;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function fill(Model $model, array $attributes): Model
    {
        foreach (self::FILLABLE_FIELDS as $field) {
            if (! array_key_exists($field, $attributes)) {
                continue;
            }

            $model->{$field} = $this->normalizeAttribute($field, $attributes[$field]);
        }

        return $model;
    }

    /**
     * Replace the CPMK or Sub-CPMK mappings for one RPS meeting.
     *
     * @param list<int> $ids
     */
    public function syncCpmkSubcpmk(ObeRpsPertemuan $model, string $mode, array $ids): void
    {
        $mode = strtolower(trim($mode));

        if (! in_array($mode, ['cpmk', 'subcpmk'], true)) {
            throw new InvalidArgumentException('Unsupported CPMK/Sub-CPMK mapping mode.');
        }

        $ids = array_values(array_unique(array_map(
            static fn (int|string $id): int => (int) $id,
            $ids,
        )));

        $targetColumn = $mode === 'cpmk' ? 'id_obe_cpmk_cpl' : 'id_obe_sub_cpmk';
        $otherColumn = $mode === 'cpmk' ? 'id_obe_sub_cpmk' : 'id_obe_cpmk_cpl';
        $pertemuanId = (int) $model->getKey();

        DB::table('obe_rps_pertemuan_cpmk')
            ->where('id_obe_rps_pertemuan', $pertemuanId)
            ->whereNotNull($otherColumn)
            ->delete();

        $currentMappings = DB::table('obe_rps_pertemuan_cpmk')
            ->where('id_obe_rps_pertemuan', $pertemuanId)
            ->whereNotNull($targetColumn);

        if ($ids === []) {
            $currentMappings->delete();

            return;
        }

        $currentMappings->whereNotIn($targetColumn, $ids)->delete();

        foreach ($ids as $id) {
            DB::table('obe_rps_pertemuan_cpmk')->updateOrInsert(
                [
                    'id_obe_rps_pertemuan' => $pertemuanId,
                    $targetColumn => $id,
                ],
                [
                    $otherColumn => null,
                ],
            );
        }
    }

    private function normalizeAttribute(string $column, mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);

        if (in_array($column, ['email', 'username', 'code', 'slug'], true)) {
            return Str::lower($value);
        }

        return $value;
    }

    private function makeModel(): ObeRpsPertemuan
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass();
    }
}
