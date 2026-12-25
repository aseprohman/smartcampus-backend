<?php

namespace Tests\Feature\Console;

use App\Modules\Shared\Application\Services\DocumentSimilaritySearchService;
use Tests\TestCase;

final class DocumentSimilarityCommandTest extends TestCase
{
    public function test_command_renders_compact_similarity_output(): void
    {
        $service = new class extends DocumentSimilaritySearchService
        {
            public function __construct() {}

            public function search(string $text, ?int $limit = null): array
            {
                return [
                    'text' => $text,
                    'query_vector' => '[0.1,0.2]',
                    'limit' => $limit ?? 10,
                    'candidate_count' => 50,
                    'matches' => [
                        [
                            'id' => 7,
                            'id_file' => 2,
                            'chunk_id' => 'dbeb9e4e-72c8-5df5-9b7c-7fe1d44cd2cd',
                            'mongo_object_id' => '6a1d71c5b922e980ff6fba1a',
                            'document_id' => '2804c0f4-70d1-4c95-a03c-ef3c7037addf',
                            'page_number' => 1,
                            'chunk_index' => 0,
                            'distance' => 0.125,
                            'similarity_score' => 0.875,
                            'mongo_text_score' => 1.0,
                            'keyword_hit_count' => 3,
                            'exact_phrase_match' => true,
                            'final_score' => 1.365,
                            'matched_content' => 'Konten kandidat pertama.',
                            'previous_content' => 'Konten sebelum kandidat.',
                            'next_content' => 'Konten sesudah kandidat.',
                            'content' => "Konten sebelum kandidat.\n\nKonten kandidat pertama.\n\nKonten sesudah kandidat.",
                            'content_snippet' => 'Konten sebelum kandidat. Konten kandidat pertama. Konten sesudah kandidat.',
                        ],
                    ],
                ];
            }
        };

        $this->app->instance(DocumentSimilaritySearchService::class, $service);

        $this->artisan('shared:documents:similarity', ['text' => 'contoh query', '--limit' => 5])
            ->expectsOutputToContain('Document similarity search completed.')
            ->expectsOutputToContain('query text: contoh query')
            ->expectsOutputToContain('requested limit: 5')
            ->expectsOutputToContain('semantic candidates: 50')
            ->expectsOutputToContain('matches found: 1')
            ->expectsOutputToContain('#1 final_score=1.365000 distance=0.125000 similarity=0.875000 mongo_text_score=1.000000 id_file=2')
            ->expectsOutputToContain('matched content: Konten kandidat pertama.')
            ->expectsOutputToContain('previous chunk: Konten sebelum kandidat.')
            ->expectsOutputToContain('next chunk: Konten sesudah kandidat.')
            ->expectsOutputToContain('context: Konten sebelum kandidat. Konten kandidat pertama. Konten sesudah kandidat.')
            ->assertExitCode(0);
    }

    public function test_command_can_render_json_output(): void
    {
        $service = new class extends DocumentSimilaritySearchService
        {
            public function __construct() {}

            public function search(string $text, ?int $limit = null): array
            {
                return [
                    'text' => $text,
                    'query_vector' => '[0.1,0.2]',
                    'limit' => $limit ?? 10,
                    'candidate_count' => 0,
                    'matches' => [],
                ];
            }
        };

        $this->app->instance(DocumentSimilaritySearchService::class, $service);

        $this->artisan('shared:documents:similarity', ['text' => 'contoh query', '--json' => true])
            ->expectsOutputToContain('"text": "contoh query"')
            ->assertExitCode(0);
    }

    public function test_command_reports_when_no_matches_are_found(): void
    {
        $service = new class extends DocumentSimilaritySearchService
        {
            public function __construct() {}

            public function search(string $text, ?int $limit = null): array
            {
                return [
                    'text' => $text,
                    'query_vector' => '[0.1,0.2]',
                    'limit' => $limit ?? 10,
                    'candidate_count' => 0,
                    'matches' => [],
                ];
            }
        };

        $this->app->instance(DocumentSimilaritySearchService::class, $service);

        $this->artisan('shared:documents:similarity', ['text' => 'contoh query'])
            ->expectsOutputToContain('No similarity matches found.')
            ->assertExitCode(0);
    }

    public function test_command_returns_failure_when_similarity_search_fails(): void
    {
        $service = new class extends DocumentSimilaritySearchService
        {
            public function __construct() {}

            public function search(string $text, ?int $limit = null): array
            {
                throw new \RuntimeException('Text embedding request failed with status 500.');
            }
        };

        $this->app->instance(DocumentSimilaritySearchService::class, $service);

        $this->artisan('shared:documents:similarity', ['text' => 'contoh query'])
            ->expectsOutputToContain('Text embedding request failed with status 500.')
            ->assertExitCode(1);
    }
}
