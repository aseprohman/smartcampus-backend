<?php

namespace Tests\Support;

use App\Modules\Shared\Application\Services\DocumentChunkMongoSource;

final class FakeDocumentChunkMongoSource implements DocumentChunkMongoSource
{
    /**
     * @var list<\Throwable>
     */
    private array $fetchAfterFailures = [];

    /**
     * @var list<\Throwable>
     */
    private array $fetchByIdsFailures = [];

    /**
     * @var list<\Throwable>
     */
    private array $searchByTextFailures = [];

    /**
     * @param  list<array<string, mixed>>  $documents
     */
    public function __construct(
        private array $documents,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchAfter(?string $mongoId, int $limit): array
    {
        if ($this->fetchAfterFailures !== []) {
            throw array_shift($this->fetchAfterFailures);
        }

        $filtered = array_values(array_filter(
            $this->documents,
            static function (array $document) use ($mongoId): bool {
                $currentId = (string) ($document['_id'] ?? '');

                if ($mongoId === null || $mongoId === '') {
                    return true;
                }

                return strcmp($currentId, $mongoId) > 0;
            },
        ));

        usort($filtered, static fn (array $left, array $right): int => strcmp((string) $left['_id'], (string) $right['_id']));

        return array_slice($filtered, 0, max($limit, 1));
    }

    /**
     * @param  list<string>  $mongoIds
     * @return list<array<string, mixed>>
     */
    public function fetchByIds(array $mongoIds): array
    {
        if ($this->fetchByIdsFailures !== []) {
            throw array_shift($this->fetchByIdsFailures);
        }

        $lookup = array_fill_keys($mongoIds, true);
        $filtered = array_values(array_filter(
            $this->documents,
            static fn (array $document): bool => isset($lookup[(string) ($document['_id'] ?? '')]),
        ));

        usort($filtered, static fn (array $left, array $right): int => strcmp((string) $left['_id'], (string) $right['_id']));

        return $filtered;
    }

    /**
     * @param  list<array{document_id:string,chunk_indexes:list<int>}>  $documentChunkWindows
     * @return list<array<string, mixed>>
     */
    public function fetchByDocumentChunkWindows(array $documentChunkWindows): array
    {
        $lookup = [];

        foreach ($documentChunkWindows as $window) {
            $documentId = trim((string) ($window['document_id'] ?? ''));

            if ($documentId === '') {
                continue;
            }

            foreach ((array) ($window['chunk_indexes'] ?? []) as $chunkIndex) {
                if (! is_numeric($chunkIndex)) {
                    continue;
                }

                $lookup[$documentId.':'.(int) $chunkIndex] = true;
            }
        }

        if ($lookup === []) {
            return [];
        }

        $filtered = array_values(array_filter(
            $this->documents,
            static function (array $document) use ($lookup): bool {
                $documentId = trim((string) ($document['document_id'] ?? ''));
                $chunkIndex = $document['chunk_index'] ?? null;

                if ($documentId === '' || ! is_numeric($chunkIndex)) {
                    return false;
                }

                return isset($lookup[$documentId.':'.(int) $chunkIndex]);
            },
        ));

        usort($filtered, static function (array $left, array $right): int {
            $leftDocumentId = (string) ($left['document_id'] ?? '');
            $rightDocumentId = (string) ($right['document_id'] ?? '');

            if ($leftDocumentId !== $rightDocumentId) {
                return strcmp($leftDocumentId, $rightDocumentId);
            }

            return ((int) ($left['chunk_index'] ?? 0)) <=> ((int) ($right['chunk_index'] ?? 0));
        });

        return $filtered;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchByText(string $query, int $limit): array
    {
        if ($this->searchByTextFailures !== []) {
            throw array_shift($this->searchByTextFailures);
        }

        $tokens = array_values(array_filter(preg_split('/[^[:alnum:]]+/u', mb_strtolower(trim($query))) ?: []));

        if ($tokens === []) {
            return [];
        }

        $filtered = array_values(array_filter(
            $this->documents,
            static function (array $document) use ($tokens): bool {
                $content = mb_strtolower(trim((string) ($document['content'] ?? '')));

                if ($content === '') {
                    return false;
                }

                foreach ($tokens as $token) {
                    if (str_contains($content, $token)) {
                        return true;
                    }
                }

                return false;
            },
        ));

        usort($filtered, static function (array $left, array $right): int {
            return ((float) ($right['score'] ?? 0)) <=> ((float) ($left['score'] ?? 0));
        });

        return array_slice($filtered, 0, max($limit, 1));
    }

    /**
     * @param  list<\Throwable>  $throwables
     */
    public function failFetchAfter(array $throwables): self
    {
        $this->fetchAfterFailures = $throwables;

        return $this;
    }

    /**
     * @param  list<\Throwable>  $throwables
     */
    public function failFetchByIds(array $throwables): self
    {
        $this->fetchByIdsFailures = $throwables;

        return $this;
    }

    /**
     * @param  list<\Throwable>  $throwables
     */
    public function failSearchByText(array $throwables): self
    {
        $this->searchByTextFailures = $throwables;

        return $this;
    }
}
