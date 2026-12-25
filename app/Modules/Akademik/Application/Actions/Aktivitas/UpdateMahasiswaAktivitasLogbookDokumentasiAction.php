<?php

// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Aktivitas\UpdateMahasiswaAktivitasLogbookDokumentasiData;
use App\Modules\Akademik\Application\Services\Aktivitas\MahasiswaAktivitasLogbookDokumentasiMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbookDokumentasi;
use App\Modules\Shared\Application\Services\FileUploadResult;
use App\Modules\Shared\Application\Services\SharedFileUploadService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use RuntimeException;

final readonly class UpdateMahasiswaAktivitasLogbookDokumentasiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaAktivitasLogbookDokumentasiMutationService $service,

        private SharedFileUploadService $fileUploadService,
    ) {}

    /**
     * @param  array<string, mixed>  $constraints
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMahasiswaAktivitasLogbookDokumentasiData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = [], ?UploadedFile $idFileFile = null
    ): MahasiswaAktivitasLogbookDokumentasi {
        $uploadResults = [];

        try {
            return $this->transactions->run(function () use ($id, $data, $constraints, $forcedAttributes, $idFileFile, &$uploadResults): MahasiswaAktivitasLogbookDokumentasi {
                $query = MahasiswaAktivitasLogbookDokumentasi::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MahasiswaAktivitasLogbookDokumentasi) {
                    throw (new ModelNotFoundException)->setModel(MahasiswaAktivitasLogbookDokumentasi::class, [$id]);
                }

                if ($idFileFile instanceof UploadedFile) {
                    $mode = $model->id_file !== null && (int) $model->id_file > 0 ? 'update' : 'insert';
                    $existingFileId = $mode === 'update' ? (int) $model->id_file : null;

                    $uploadResult = $this->fileUploadService->storeOrUpdateDetailed(
                        $idFileFile,
                        $this->resolveUploadCategoryId('id_file'),
                        $mode,
                        $existingFileId,
                    );
                    $uploadResults[] = $uploadResult;
                    $forcedAttributes['id_file'] = $uploadResult->fileId;
                }

                $this->service->fill($model, array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh()->load('file');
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
            'id_file' => 'shared.file_upload_categories.mahasiswa_aktivitas_logbook_dokumentasi.id_file',
            default => null,
        };

        $categoryId = $configKey !== null ? (int) config($configKey, 0) : 0;

        if ($categoryId < 1) {
            throw new RuntimeException(sprintf(
                'Konfigurasi file upload category untuk kolom [%s] pada tabel [mahasiswa_aktivitas_logbook_dokumentasi] belum tersedia.',
                $column
            ));
        }

        return $categoryId;
    }
}
