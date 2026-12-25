<?php

// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Aktivitas\CreateMahasiswaAktivitasLogbookDokumentasiData;
use App\Modules\Akademik\Application\Services\Aktivitas\MahasiswaAktivitasLogbookDokumentasiMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbookDokumentasi;
use App\Modules\Shared\Application\Services\FileUploadResult;
use App\Modules\Shared\Application\Services\SharedFileUploadService;
use Illuminate\Http\UploadedFile;
use RuntimeException;

final readonly class CreateMahasiswaAktivitasLogbookDokumentasiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaAktivitasLogbookDokumentasiMutationService $service,

        private SharedFileUploadService $fileUploadService,
    ) {}

    /**
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(CreateMahasiswaAktivitasLogbookDokumentasiData $data, ?string $actorId = null, array $forcedAttributes = [], ?UploadedFile $idFileFile = null): MahasiswaAktivitasLogbookDokumentasi
    {
        $uploadResults = [];

        try {
            return $this->transactions->run(function () use ($data, $forcedAttributes, $idFileFile, &$uploadResults): MahasiswaAktivitasLogbookDokumentasi {
                if ($idFileFile instanceof UploadedFile) {
                    $uploadResult = $this->fileUploadService->storeOrUpdateDetailed(
                        $idFileFile,
                        $this->resolveUploadCategoryId('id_file'),
                        'insert',
                    );
                    $uploadResults[] = $uploadResult;
                    $forcedAttributes['id_file'] = $uploadResult->fileId;
                }

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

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
