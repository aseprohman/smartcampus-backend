<?php

namespace Tests\Unit\Shared;

use App\Modules\Shared\Application\Services\DocumentSimilaritySearchService;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\Support\FakeDocumentChunkMongoSource;
use Tests\Support\SharedMongoChunkSyncDatabase;
use Tests\TestCase;

final class DocumentSimilaritySearchServiceTest extends TestCase
{
    use SharedMongoChunkSyncDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSharedMongoChunkSyncDatabase();
        config()->set('documents.parser.base_url', 'http://fastapi.test/docparser');
        config()->set('documents.similarity_search.base_url', null);
        config()->set('documents.similarity_search.default_limit', 10);
        config()->set('documents.similarity_search.content_snippet_length', 80);
        config()->set('documents.similarity_search.rerank_enabled', false);
        config()->set('documents.similarity_search.dense_candidate_limit', 100);
    }

    protected function tearDown(): void
    {
        $this->tearDownSharedMongoChunkSyncDatabase();

        parent::tearDown();
    }

    public function test_it_uses_top_fifty_semantic_candidates_and_reranks_with_mongo_fulltext_context(): void
    {
        Http::fake([
            'http://fastapi.test/docparser/embed' => Http::response([
                'embedding' => '[0.1, 0.2, 0.3]',
            ], 200),
        ]);

        $service = new DocumentSimilaritySearchService(
            mongoSource: new FakeDocumentChunkMongoSource([
                [
                    '_id' => '6a1d71c5b922e980ff6fba19',
                    'document_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                    'chunk_index' => 4,
                    'content' => 'Konten sebelum kandidat.',
                ],
                [
                    '_id' => '6a1d71c5b922e980ff6fba1a',
                    'document_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                    'chunk_index' => 5,
                    'content' => 'Program kurikulum 2025 dan AI untuk kampus modern.',
                    'score' => 9.5,
                ],
                [
                    '_id' => '6a1d71c5b922e980ff6fba1b',
                    'document_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                    'chunk_index' => 6,
                    'content' => 'Konten sesudah kandidat.',
                ],
                [
                    '_id' => '6a1d71c5b922e980ff6fba1c',
                    'document_id' => '7d2dfc18-0e52-401d-b3ca-845e8ea57ed8',
                    'chunk_index' => 1,
                    'content' => 'Beasiswa kampus internasional untuk mahasiswa.',
                    'score' => 1.5,
                ],
            ]),
            candidateSearchResolver: function (string $vector, int $limit): array {
                self::assertSame('[0.1,0.2,0.3]', $vector);
                self::assertSame(100, $limit);

                return [
                    [
                        'id' => 7,
                        'id_file' => 2,
                        'chunk_id' => 'dbeb9e4e-72c8-5df5-9b7c-7fe1d44cd2cd',
                        'mongo_object_id' => '6a1d71c5b922e980ff6fba1a',
                        'page_number' => 1,
                        'chunk_index' => 5,
                        'distance' => 0.2,
                    ],
                    [
                        'id' => 8,
                        'id_file' => 3,
                        'chunk_id' => 'd5d4d1a0-7b4b-4a4c-a81a-f4465f4afcce',
                        'mongo_object_id' => '6a1d71c5b922e980ff6fba1c',
                        'page_number' => 2,
                        'chunk_index' => 1,
                        'distance' => 0.05,
                    ],
                ];
            },
        );

        $result = $service->search('Kurikulum 2025 dan AI', 2);

        self::assertSame('Kurikulum 2025 dan AI', $result['text']);
        self::assertSame('[0.1,0.2,0.3]', $result['query_vector']);
        self::assertSame(2, $result['limit']);
        self::assertSame(2, $result['candidate_count']);
        self::assertCount(2, $result['matches']);
        self::assertSame('6a1d71c5b922e980ff6fba1c', $result['matches'][0]['mongo_object_id']);
        self::assertSame(0.95, $result['matches'][0]['similarity_score']);
        self::assertGreaterThan($result['matches'][1]['final_score'], $result['matches'][0]['final_score']);
    }

    public function test_it_limits_final_results_to_top_ten_after_reranking(): void
    {
        Http::fake([
            'http://fastapi.test/docparser/embed' => Http::response([
                'embedding' => [0.4, 0.5],
            ], 200),
        ]);

        $documents = [];
        $candidates = [];

        for ($index = 0; $index < 12; $index++) {
            $mongoId = sprintf('6a1d71c5b922e980ff6fba%02d', $index + 10);
            $documents[] = [
                '_id' => $mongoId,
                'document_id' => 'doc-'.$index,
                'chunk_index' => $index,
                'content' => 'Kurikulum AI kandidat '.$index,
                'score' => 12 - $index,
            ];
            $candidates[] = [
                'id' => $index + 1,
                'id_file' => $index + 101,
                'chunk_id' => sprintf('00000000-0000-0000-0000-%012d', $index + 1),
                'mongo_object_id' => $mongoId,
                'page_number' => 1,
                'chunk_index' => $index,
                'distance' => 0.01 * ($index + 1),
            ];
        }

        $service = new DocumentSimilaritySearchService(
            mongoSource: new FakeDocumentChunkMongoSource($documents),
            candidateSearchResolver: static fn (): array => $candidates,
        );

        $result = $service->search('Kurikulum AI', 25);

        self::assertSame(10, $result['limit']);
        self::assertCount(10, $result['matches']);
    }

    public function test_it_does_not_count_candidates_whose_visible_score_is_zero_percent(): void
    {
        Http::fake([
            'http://fastapi.test/docparser/embed' => Http::response([
                'embedding' => [0.4, 0.5],
            ], 200),
        ]);

        $visibleMongoId = '6a1d71c5b922e980ff6fba1a';
        $zeroMongoId = '6a1d71c5b922e980ff6fba1b';
        $service = new DocumentSimilaritySearchService(
            mongoSource: new FakeDocumentChunkMongoSource([
                [
                    '_id' => $visibleMongoId,
                    'document_id' => 'visible-document',
                    'chunk_index' => 0,
                    'content' => 'Kandidat dengan similarity satu persen.',
                ],
                [
                    '_id' => $zeroMongoId,
                    'document_id' => 'zero-document',
                    'chunk_index' => 0,
                    'content' => 'Kandidat dengan similarity nol persen.',
                ],
            ]),
            candidateSearchResolver: static fn (): array => [
                [
                    'id' => 1,
                    'id_file' => 1,
                    'mongo_object_id' => $visibleMongoId,
                    'page_number' => 1,
                    'chunk_index' => 0,
                    'distance' => 0.99,
                ],
                [
                    'id' => 2,
                    'id_file' => 2,
                    'mongo_object_id' => $zeroMongoId,
                    'page_number' => 1,
                    'chunk_index' => 0,
                    'distance' => 1.0,
                ],
            ],
        );

        $result = $service->search('contoh query', 10);

        self::assertSame(1, $result['candidate_count']);
        self::assertCount(1, $result['matches']);
        self::assertSame($visibleMongoId, $result['matches'][0]['mongo_object_id']);
    }

    public function test_it_excludes_orphaned_postgresql_candidates_without_active_mongo_content(): void
    {
        Http::fake([
            'http://fastapi.test/docparser/embed' => Http::response([
                'embedding' => [0.4, 0.5],
            ], 200),
        ]);

        $service = new DocumentSimilaritySearchService(
            mongoSource: new FakeDocumentChunkMongoSource([]),
            candidateSearchResolver: static fn (): array => [[
                'id' => 7,
                'id_file' => 2,
                'chunk_id' => 'dbeb9e4e-72c8-5df5-9b7c-7fe1d44cd2cd',
                'mongo_object_id' => '6a1d71c5b922e980ff6fba1a',
                'page_number' => 1,
                'chunk_index' => 0,
                'distance' => 0.2,
            ]],
        );

        $result = $service->search('contoh query', 5);

        self::assertSame(5, $result['limit']);
        self::assertSame([], $result['matches']);
    }

    public function test_it_fails_when_parser_response_has_no_embedding(): void
    {
        Http::fake([
            'http://fastapi.test/docparser/embed' => Http::response([
            ], 200),
        ]);

        $service = new DocumentSimilaritySearchService(
            mongoSource: new FakeDocumentChunkMongoSource([]),
            candidateSearchResolver: static fn (): array => [],
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Text embedding response is missing embedding data.');

        $service->search('contoh query');
    }

    public function test_it_fails_explicitly_when_mongo_fulltext_search_fails(): void
    {
        Http::fake([
            'http://fastapi.test/docparser/embed' => Http::response([
                'embedding' => '[0.1, 0.2, 0.3]',
            ], 200),
        ]);

        $mongoSource = (new FakeDocumentChunkMongoSource([]))
            ->failSearchByText([new RuntimeException('MongoDB fulltext search is unavailable.')]);

        $service = new DocumentSimilaritySearchService(
            mongoSource: $mongoSource,
            candidateSearchResolver: static fn (): array => [],
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('MongoDB fulltext search is unavailable.');

        $service->search('contoh query');
    }

    public function test_it_falls_back_to_semantic_ranking_when_optional_reranker_fails(): void
    {
        config()->set('documents.similarity_search.rerank_enabled', true);
        config()->set('documents.similarity_search.rerank_fail_open', true);
        Http::fake([
            'http://fastapi.test/docparser/embed' => Http::response([
                'embedding' => [0.4, 0.5],
            ], 200),
            'http://fastapi.test/docparser/rerank' => Http::response([], 503),
        ]);

        $mongoId = '6a1d71c5b922e980ff6fba1a';
        $service = new DocumentSimilaritySearchService(
            mongoSource: new FakeDocumentChunkMongoSource([[
                '_id' => $mongoId,
                'document_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                'chunk_index' => 0,
                'content' => 'Kurikulum kampus',
            ]]),
            candidateSearchResolver: static fn (): array => [[
                'id' => 7,
                'id_file' => 2,
                'chunk_id' => 'dbeb9e4e-72c8-5df5-9b7c-7fe1d44cd2cd',
                'mongo_object_id' => $mongoId,
                'page_number' => 1,
                'chunk_index' => 0,
                'distance' => 0.2,
            ]],
        );

        $result = $service->search('kurikulum', 1);

        self::assertCount(1, $result['matches']);
        self::assertNull($result['matches'][0]['reranker_score']);
        self::assertSame(0.8, $result['matches'][0]['final_score']);
        self::assertSame('dense_fallback', $result['ranking_mode']);
    }

    public function test_it_fails_when_required_reranker_is_unavailable(): void
    {
        config()->set('documents.similarity_search.rerank_enabled', true);
        config()->set('documents.similarity_search.rerank_fail_open', false);
        Http::fake([
            'http://fastapi.test/docparser/embed' => Http::response([
                'embedding' => [0.4, 0.5],
            ], 200),
            'http://fastapi.test/docparser/rerank' => Http::response([], 503),
        ]);

        $mongoId = '6a1d71c5b922e980ff6fba1a';
        $service = new DocumentSimilaritySearchService(
            mongoSource: new FakeDocumentChunkMongoSource([[
                '_id' => $mongoId,
                'document_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                'chunk_index' => 0,
                'content' => 'Kurikulum kampus',
            ]]),
            candidateSearchResolver: static fn (): array => [[
                'id' => 7,
                'id_file' => 2,
                'chunk_id' => 'dbeb9e4e-72c8-5df5-9b7c-7fe1d44cd2cd',
                'mongo_object_id' => $mongoId,
                'page_number' => 1,
                'chunk_index' => 0,
                'distance' => 0.2,
            ]],
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Document reranking request failed with status 503.');

        $service->search('kurikulum', 1);
    }

    public function test_it_fails_when_required_reranker_returns_incomplete_scores(): void
    {
        config()->set('documents.similarity_search.rerank_enabled', true);
        config()->set('documents.similarity_search.rerank_fail_open', false);
        Http::fake([
            'http://fastapi.test/docparser/embed' => Http::response([
                'embedding' => [0.4, 0.5],
            ], 200),
            'http://fastapi.test/docparser/rerank' => Http::response([
                'results' => [],
            ], 200),
        ]);

        $mongoId = '6a1d71c5b922e980ff6fba1a';
        $service = new DocumentSimilaritySearchService(
            mongoSource: new FakeDocumentChunkMongoSource([[
                '_id' => $mongoId,
                'document_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                'chunk_index' => 0,
                'content' => 'Kurikulum kampus',
            ]]),
            candidateSearchResolver: static fn (): array => [[
                'id' => 7,
                'id_file' => 2,
                'chunk_id' => 'dbeb9e4e-72c8-5df5-9b7c-7fe1d44cd2cd',
                'mongo_object_id' => $mongoId,
                'page_number' => 1,
                'chunk_index' => 0,
                'distance' => 0.2,
            ]],
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Document reranking returned 0 scores for 1 candidates.');

        $service->search('kurikulum', 1);
    }

    public function test_it_rejects_unknown_retrieval_mode(): void
    {
        config()->set('documents.similarity_search.retrieval_mode', 'unexpected');
        $service = new DocumentSimilaritySearchService(
            mongoSource: new FakeDocumentChunkMongoSource([]),
            candidateSearchResolver: static fn (): array => [],
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Document retrieval mode must be exact or hnsw.');

        $service->search('kurikulum');
    }
}
