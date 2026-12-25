<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeBahanKajianData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeBahanKajianMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeBahanKajian;

use App\Modules\Shared\Application\Services\FileUploadResult;
use App\Modules\Shared\Application\Services\SharedFileUploadService;
use App\Modules\Shared\Application\Services\UploadedDocumentParseDispatcher;
use Illuminate\Http\UploadedFile;
use RuntimeException;


final readonly class CreateObeBahanKajianAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeBahanKajianMutationService $service,

        private SharedFileUploadService $fileUploadService,
        private UploadedDocumentParseDispatcher $documentParseDispatcher,
    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeBahanKajianData $data, ?string $actorId = null, array $forcedAttributes = [], ?UploadedFile $idFileFile = null): ObeBahanKajian
    {
        $uploadResults = [];

        try {
            $model = $this->transactions->run(function () use ($data, $actorId, $forcedAttributes, $idFileFile, &$uploadResults): ObeBahanKajian {
                if ($idFileFile instanceof UploadedFile) {
                    $uploadResult = $this->fileUploadService->storeOrUpdateDetailed(
                        $idFileFile,
                        $this->resolveUploadCategoryId('id_file'),
                        'insert',
                        disk: 's3',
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

        foreach ($uploadResults as $uploadResult) {
            if ($uploadResult instanceof FileUploadResult) {
                $this->documentParseDispatcher->dispatch($uploadResult->fileId);
            }
        }

        return $model;
    }

    private function resolveUploadCategoryId(string $column): int
    {
        $configKey = match ($column) {
            'id_file' => 'shared.file_upload_categories.obe_bahan_kajian.id_file',
            default => null,
        };

        $categoryId = $configKey !== null ? (int) config($configKey, 0) : 0;

        if ($categoryId < 1) {
            throw new RuntimeException(sprintf(
                'Konfigurasi file upload category untuk kolom [%s] pada tabel [obe_bahan_kajian] belum tersedia.',
                $column
            ));
        }

        return $categoryId;
    }
}
