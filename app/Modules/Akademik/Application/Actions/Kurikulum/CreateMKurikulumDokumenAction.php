<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateMKurikulumDokumenData;
use App\Modules\Akademik\Application\Services\Kurikulum\MKurikulumDokumenMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumDokumen;

use App\Modules\Shared\Application\Services\FileUploadResult;
use App\Modules\Shared\Application\Services\SharedFileUploadService;
use Illuminate\Http\UploadedFile;
use RuntimeException;


final readonly class CreateMKurikulumDokumenAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MKurikulumDokumenMutationService $service,

        private SharedFileUploadService $fileUploadService,
    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMKurikulumDokumenData $data, ?string $actorId = null, array $forcedAttributes = [], ?UploadedFile $idFileFile = null): MKurikulumDokumen
    {
        $uploadResults = [];

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes, $idFileFile): MKurikulumDokumen {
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
            'id_file' => 'shared.file_upload_categories.m_kurikulum_dokumen.id_file',
            default => null,
        };

        $categoryId = $configKey !== null ? (int) config($configKey, 0) : 0;

        if ($categoryId < 1) {
            throw new RuntimeException(sprintf(
                'Konfigurasi file upload category untuk kolom [%s] pada tabel [m_kurikulum_dokumen] belum tersedia.',
                $column
            ));
        }

        return $categoryId;
    }
}