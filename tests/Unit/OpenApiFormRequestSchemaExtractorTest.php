<?php

namespace Tests\Unit;

use App\Modules\Keuangan\Presentation\Http\Requests\Seting\StoreMPaymentVendorRequest;
use App\Modules\LMS\Presentation\Http\Requests\Learning\StoreCourseOfferingRequest;
use App\Modules\Tenant\Presentation\Http\Requests\Sarpras\StoreMJenisRuanganRequest;
use Superapps\OpenApiGenerator\Services\FormRequestSchemaExtractor;
use Tests\TestCase;

final class OpenApiFormRequestSchemaExtractorTest extends TestCase
{
    public function test_it_excludes_prohibited_fields_from_request_schema(): void
    {
        $schema = app(FormRequestSchemaExtractor::class)->schema(StoreMJenisRuanganRequest::class);

        self::assertSame('object', $schema['type']);
        self::assertArrayHasKey('jenis_ruangan', $schema['properties']);
        self::assertArrayNotHasKey('id', $schema['properties']);
        self::assertArrayNotHasKey('created_at', $schema['properties']);
        self::assertArrayNotHasKey('updated_at', $schema['properties']);
        self::assertArrayNotHasKey('deleted_at', $schema['properties']);
        self::assertSame(['jenis_ruangan'], $schema['required']);
    }

    public function test_it_marks_file_upload_fields_as_binary_string_schema(): void
    {
        $schema = app(FormRequestSchemaExtractor::class)->schema(StoreMPaymentVendorRequest::class);
        $fileSchema = $schema['properties']['id_image_brand_file'];

        self::assertSame(['string', 'null'], $fileSchema['type']);
        self::assertSame('binary', $fileSchema['format']);
        self::assertArrayNotHasKey('example', $fileSchema);
    }

    public function test_it_treats_timestamp_names_and_json_maps_as_their_wire_types(): void
    {
        $schema = app(FormRequestSchemaExtractor::class)->schema(StoreCourseOfferingRequest::class);

        self::assertSame('date-time', $schema['properties']['start_at']['format']);
        self::assertSame('object', $schema['properties']['settings']['type']);
        self::assertTrue($schema['properties']['settings']['additionalProperties']);
    }
}
