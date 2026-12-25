<?php

namespace Tests\Unit;

use Superapps\OpenApiGenerator\Services\OpenApiDocumentBuilder;
use Tests\TestCase;

final class OpenApiDocumentBuilderTest extends TestCase
{
    public function test_it_groups_master_module_tags_by_controller_folder(): void
    {
        $result = app(OpenApiDocumentBuilder::class)->build('Master');
        $tags = collect($result->document['tags'])->pluck('name')->all();

        self::assertContains('Master', $tags);
        self::assertContains('Wilayah', $tags);

        $indexOperation = $result->document['paths']['/api/master/referensi/']['get']
            ?? $result->document['paths']['/api/master/referensi']['get']
            ?? null;

        self::assertIsArray($indexOperation);
        self::assertSame(['Master'], $indexOperation['tags']);
    }

    public function test_common_error_responses_use_meta_correlation_id_shape(): void
    {
        $result = app(OpenApiDocumentBuilder::class)->build('Master');
        $schema = $result->document['components']['responses']['ValidationError']['content']['application/json']['schema'];

        self::assertArrayHasKey('meta', $schema['properties']);
        self::assertArrayHasKey('correlation_id', $schema['properties']['meta']['properties']);
        self::assertArrayNotHasKey('correlation_id', $schema['properties']);
    }
}
