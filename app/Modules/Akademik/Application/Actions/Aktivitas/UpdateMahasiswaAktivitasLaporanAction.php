<?php

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Aktivitas\UpdateMahasiswaAktivitasLaporanData;
use App\Modules\Akademik\Application\Services\Aktivitas\MahasiswaAktivitasLaporanMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLaporan;
use App\Modules\Shared\Application\Services\FileUploadResult;
use App\Modules\Shared\Application\Services\SharedFileUploadService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use RuntimeException;

final readonly class UpdateMahasiswaAktivitasLaporanAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaAktivitasLaporanMutationService $service,

        private SharedFileUploadService $fileUploadService,
    ) {}

    /**
     * @param  array<string, mixed>  $constraints
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMahasiswaAktivitasLaporanData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = [], ?UploadedFile $idFileLaporanFile = null
    ): MahasiswaAktivitasLaporan {
        $uploadResults = [];

        try {
            return $this->transactions->run(function () use ($id, $data, $constraints, $forcedAttributes, $idFileLaporanFile, &$uploadResults): MahasiswaAktivitasLaporan {
                $query = MahasiswaAktivitasLaporan::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MahasiswaAktivitasLaporan) {
                    throw (new ModelNotFoundException)->setModel(MahasiswaAktivitasLaporan::class, [$id]);
                }

                if ($idFileLaporanFile instanceof UploadedFile) {
                    $mode = $model->id_file_laporan !== null && (int) $model->id_file_laporan > 0 ? 'update' : 'insert';
                    $existingFileId = $mode === 'update' ? (int) $model->id_file_laporan : null;

                    $uploadResult = $this->fileUploadService->storeOrUpdateDetailed(
                        $idFileLaporanFile,
                        $this->resolveUploadCategoryId('id_file_laporan'),
                        $mode,
                        $existingFileId,
                    );
                    $uploadResults[] = $uploadResult;
                    $forcedAttributes['id_file_laporan'] = $uploadResult->fileId;
                }

                $this->service->fill($model, array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {
            foreach ($uploadResults as $uploadResult) {
                if (! $uploadResult instanceof FileUploadResult) {
                    continue;
                }

                $uploadResult->deleteStoredObject();
            }
            throw $throwable;
        }
    }

    private function resolveUploadCategoryId(string $column): int
    {
        $configKey = match ($column) {
            'id_file_laporan' => 'shared.file_upload_categories.mahasiswa_aktivitas_laporan.id_file_laporan',
            default => null,
        };

        $categoryId = $configKey !== null ? (int) config($configKey, 0) : 0;

        if ($categoryId < 1) {
            throw new RuntimeException(sprintf(
                'Konfigurasi file upload category untuk kolom [%s] pada tabel [mahasiswa_aktivitas_laporan] belum tersedia.',
                $column
            ));
        }

        return $categoryId;
    }
}
