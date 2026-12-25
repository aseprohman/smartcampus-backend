<?php

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Aktivitas\CreateMahasiswaAktivitasLaporanData;
use App\Modules\Akademik\Application\Services\Aktivitas\MahasiswaAktivitasLaporanMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLaporan;
use App\Modules\Shared\Application\Services\FileUploadResult;
use App\Modules\Shared\Application\Services\SharedFileUploadService;
use Illuminate\Http\UploadedFile;
use RuntimeException;

final readonly class CreateMahasiswaAktivitasLaporanAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaAktivitasLaporanMutationService $service,

        private SharedFileUploadService $fileUploadService,
    ) {}

    /**
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(CreateMahasiswaAktivitasLaporanData $data, ?string $actorId = null, array $forcedAttributes = [], ?UploadedFile $idFileLaporanFile = null): MahasiswaAktivitasLaporan
    {
        $uploadResults = [];

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes, $idFileLaporanFile, &$uploadResults): MahasiswaAktivitasLaporan {
                if ($idFileLaporanFile instanceof UploadedFile) {
                    $uploadResult = $this->fileUploadService->storeOrUpdateDetailed(
                        $idFileLaporanFile,
                        $this->resolveUploadCategoryId('id_file_laporan'),
                        'insert',
                    );
                    $uploadResults[] = $uploadResult;
                    $forcedAttributes['id_file_laporan'] = $uploadResult->fileId;
                }

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->created_by = $actorId;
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
