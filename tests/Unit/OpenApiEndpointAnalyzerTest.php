<?php

namespace Tests\Unit;

use Illuminate\Routing\Route as LaravelRoute;
use Superapps\OpenApiGenerator\Services\EndpointAnalyzer;
use Tests\TestCase;

final class OpenApiEndpointAnalyzerTest extends TestCase
{
    public function test_it_builds_paginated_response_and_groups_tag_by_controller_folder(): void
    {
        $descriptor = app(EndpointAnalyzer::class)->analyze('Tenant', $this->findRoute('tenant.sarpras.jenis-ruangan.index'));
        $schema = $descriptor->operation['responses']['200']['content']['application/json']['schema'];

        self::assertSame(['Sarpras'], $descriptor->operation['tags']);
        self::assertSame('array', $schema['properties']['data']['type']);
        self::assertArrayHasKey('pagination', $schema['properties']['meta']['properties']);
        self::assertArrayNotHasKey('correlation_id', $schema['properties']);
    }

    public function test_it_builds_created_response_and_uses_request_schema_without_prohibited_fields(): void
    {
        $descriptor = app(EndpointAnalyzer::class)->analyze('Tenant', $this->findRoute('tenant.sarpras.jenis-ruangan.store'));
        $requestSchema = $descriptor->schemas['StoreMJenisRuanganRequest'];
        $responseSchema = $descriptor->operation['responses']['201']['content']['application/json']['schema'];

        self::assertArrayHasKey('jenis_ruangan', $requestSchema['properties']);
        self::assertArrayNotHasKey('id', $requestSchema['properties']);
        self::assertSame('#/components/schemas/MJenisRuanganResource', $responseSchema['properties']['data']['$ref']);
        self::assertArrayHasKey('meta', $responseSchema['properties']);
        self::assertArrayHasKey('correlation_id', $responseSchema['properties']['meta']['properties']);
    }

    public function test_it_adds_detected_error_status_from_controller_flow(): void
    {
        $descriptor = app(EndpointAnalyzer::class)->analyze('Tenant', $this->findRoute('tenant.sarpras.jenis-ruangan.show'));

        self::assertArrayHasKey('404', $descriptor->operation['responses']);
        self::assertSame('Error', $descriptor->operation['responses']['404']['description']);
    }

    public function test_it_builds_paginated_akademik_resource_schema_from_real_resource_fields(): void
    {
        $descriptor = app(EndpointAnalyzer::class)->analyze('Akademik', $this->findRoute('akademik.aktivitas.jenis.index'));
        $schema = $descriptor->operation['responses']['200']['content']['application/json']['schema'];
        $resourceSchema = $descriptor->schemas['MJenisAktivitaResource'];

        self::assertSame('#/components/schemas/MJenisAktivitaResource', $schema['properties']['data']['items']['$ref']);
        self::assertFalse($resourceSchema['additionalProperties']);
        self::assertSame(['string', 'null'], $resourceSchema['properties']['jenis_aktivitas']['type']);
        self::assertSame('boolean', $resourceSchema['properties']['kampus_merdeka']['type']);
        self::assertSame(['integer', 'null'], $resourceSchema['properties']['id_feeder']['type']);
        self::assertSame('boolean', $resourceSchema['properties']['is_mbkm']['type']);
        self::assertArrayNotHasKey('additionalProp1', $resourceSchema['properties']);
    }

    public function test_it_uses_multipart_form_data_for_requests_with_file_upload_fields(): void
    {
        $descriptor = app(EndpointAnalyzer::class)->analyze('Keuangan', $this->findRoute('keuangan.seting.payment-vendor.store'));
        $requestBodyContent = $descriptor->operation['requestBody']['content'];

        self::assertArrayHasKey('multipart/form-data', $requestBodyContent);
        self::assertArrayNotHasKey('application/json', $requestBodyContent);
        self::assertSame(
            '#/components/schemas/StoreMPaymentVendorRequest',
            $requestBodyContent['multipart/form-data']['schema']['$ref'],
        );
    }

    public function test_it_exposes_get_form_request_fields_as_query_parameters(): void
    {
        $descriptor = app(EndpointAnalyzer::class)->analyze('LMS', $this->findRoute('lms.learning.course-offering.index'));
        $parameters = collect($descriptor->operation['parameters'])->keyBy('name');

        self::assertSame('query', $parameters->get('page')['in']);
        self::assertSame('integer', $parameters->get('page')['schema']['type']);
        self::assertSame('query', $parameters->get('per_page')['in']);
        self::assertFalse($parameters->get('per_page')['required']);
    }

    public function test_route_resource_default_types_shared_controller_responses(): void
    {
        $descriptor = app(EndpointAnalyzer::class)->analyze('LMS', $this->findRoute('lms.me.courses.index'));
        $schema = $descriptor->operation['responses']['200']['content']['application/json']['schema'];

        self::assertSame('#/components/schemas/MyCourseResource', $schema['properties']['data']['items']['$ref']);
        self::assertArrayHasKey('MyCourseResource', $descriptor->schemas);
    }

    public function test_it_infers_numeric_path_parameter_constraints(): void
    {
        $descriptor = app(EndpointAnalyzer::class)->analyze('LMS', $this->findRoute('lms.learning.course-offering.show'));
        $parameter = collect($descriptor->operation['parameters'])->firstWhere('name', 'courseOfferingId');

        self::assertSame('integer', $parameter['schema']['type']);
    }

    public function test_it_infers_uuid_path_parameter_before_numeric_fragments(): void
    {
        $descriptor = app(EndpointAnalyzer::class)->analyze('Survey', $this->findRoute('survey.public.campaigns.form'));
        $parameter = collect($descriptor->operation['parameters'])->firstWhere('name', 'campaignUid');

        self::assertSame('string', $parameter['schema']['type']);
        self::assertSame('uuid', $parameter['schema']['format']);
    }

    private function findRoute(string $name): LaravelRoute
    {
        $route = app('router')->getRoutes()->getByName($name);
        self::assertInstanceOf(LaravelRoute::class, $route);

        return $route;
    }
}
