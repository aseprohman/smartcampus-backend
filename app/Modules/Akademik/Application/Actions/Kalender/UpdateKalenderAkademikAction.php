<?php

namespace App\Modules\Akademik\Application\Actions\Kalender;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kalender\UpdateKalenderAkademikData;
use App\Modules\Akademik\Application\Services\Kalender\KalenderAkademikMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kalender\KalenderAkademik;
use App\Modules\Shared\Application\Services\FileUploadResult;
use App\Modules\Shared\Application\Services\SharedFileUploadService;
use Illuminate\Http\UploadedFile;
use RuntimeException;

final readonly class UpdateKalenderAkademikAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private KalenderAkademikMutationService $service,
        private SharedFileUploadService $fileUploadService,
    ) {}

    public function execute(
        string $id,
        UpdateKalenderAkademikData $data,
        ?string $actorId = null,
        ?UploadedFile $idFileDokumenFile = null,
    ): KalenderAkademik
    {
        $uploadResults = [];

        try {
            return $this->transactions->run(function () use ($id, $data, $idFileDokumenFile, &$uploadResults): KalenderAkademik {
                $model = KalenderAkademik::findOrFail($id);
                $attributes = $data->attributes;

                if ($idFileDokumenFile instanceof UploadedFile) {
                    $mode = $model->id_file_dokumen ? 'update' : 'insert';
                    $uploadResult = $this->fileUploadService->storeOrUpdateDetailed(
                        $idFileDokumenFile,
                        $this->resolveUploadCategoryId(),
                        $mode,
                        $model->id_file_dokumen ? (int) $model->id_file_dokumen : null,
                    );
                    $uploadResults[] = $uploadResult;
                    $attributes['id_file_dokumen'] = $uploadResult->fileId;
                }

                $this->service->fill($model, $attributes)->saveOrFail();

                return $model->refresh()->load(['tahunAkademik', 'agendaAkademik.kategoriAgenda', 'fileDokumen']);
            });
        } catch (\Throwable $throwable) {
            foreach ($uploadResults as $uploadResult) {
                if ($uploadResult instanceof FileUploadResult) {
                    $uploadResult->deleteStoredObject();
                }
            }

            throw $throwable;
        }
    }

    private function resolveUploadCategoryId(): int
    {
        $categoryId = (int) config('shared.file_upload_categories.kalender_akademik.id_file_dokumen', 0);

        if ($categoryId < 1) {
            throw new RuntimeException('Konfigurasi kategori upload dokumen kalender akademik belum tersedia.');
        }

        return $categoryId;
    }
}
