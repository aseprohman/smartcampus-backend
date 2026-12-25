<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeBahanKajianData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeBahanKajianMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeBahanKajian;
use Illuminate\Database\Eloquent\ModelNotFoundException;

use App\Modules\Shared\Application\Services\FileUploadResult;
use App\Modules\Shared\Application\Services\SharedFileUploadService;
use App\Modules\Shared\Application\Services\UploadedDocumentParseDispatcher;
use Illuminate\Http\UploadedFile;
use RuntimeException;


final readonly class UpdateObeBahanKajianAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeBahanKajianMutationService $service,

        private SharedFileUploadService $fileUploadService,
        private UploadedDocumentParseDispatcher $documentParseDispatcher,
    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateObeBahanKajianData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = [], ?UploadedFile $idFileFile = null
    ): ObeBahanKajian
    {
        $uploadResults = [];

        try {
            $model = $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes, $idFileFile, &$uploadResults): ObeBahanKajian {
                $query = ObeBahanKajian::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof ObeBahanKajian) {
                    throw (new ModelNotFoundException())->setModel(ObeBahanKajian::class, [$id]);
                }

                if ($idFileFile instanceof UploadedFile) {
                    $mode = $model->id_file !== null && (int) $model->id_file > 0 ? 'update' : 'insert';
                    $existingFileId = $mode === 'update' ? (int) $model->id_file : null;

                    $uploadResult = $this->fileUploadService->storeOrUpdateDetailed(
                        $idFileFile,
                        $this->resolveUploadCategoryId('id_file'),
                        $mode,
                        $existingFileId,
                        disk: 's3',
                    );
                    $uploadResults[] = $uploadResult;
                    $forcedAttributes['id_file'] = $uploadResult->fileId;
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

        foreach ($uploadResults as $uploadResult) {
            if (! $uploadResult instanceof FileUploadResult) {
                continue;
            }

            $uploadResult->deletePreviousStoredObject();
            $this->documentParseDispatcher->dispatch($uploadResult->fileId);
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
