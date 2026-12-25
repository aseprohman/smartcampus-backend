<?php

namespace Tests\Unit\Modules\Survey;

use App\Modules\Survey\Application\Services\SurveyScoringService;
use App\Modules\Survey\Infrastructure\Eloquent\Campaign\SurveyCampaign;
use App\Modules\Survey\Infrastructure\Eloquent\Participant\SurveyParticipant;
use App\Modules\Survey\Infrastructure\Eloquent\Response\SurveyResponse;
use App\Modules\Survey\Presentation\Http\Requests\Response\ResumePublicResponseRequest;
use App\Modules\Survey\Presentation\Http\Requests\Response\SavePublicResponseRequest;
use App\Modules\Survey\Presentation\Http\Requests\Response\StartPublicResponseRequest;
use App\Modules\Survey\Presentation\Http\Resources\Campaign\SurveyCampaignResource;
use App\Modules\Survey\Presentation\Http\Resources\Participant\SurveyParticipantResource;
use App\Modules\Survey\Presentation\Http\Resources\Response\SurveyResponseResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class SurveyBackendContractTest extends TestCase
{
    public function test_required_survey_routes_are_registered_with_expected_security_boundary(): void
    {
        $public = Route::getRoutes()->getByName('survey.public.responses.start');
        self::assertNotNull($public);
        self::assertNotContains('auth:api', $public->gatherMiddleware());
        self::assertContains('throttle:survey-public', $public->gatherMiddleware());

        foreach ([
            'survey.instrument-versions.questions.sync',
            'survey.instrument-versions.clone',
            'survey.campaigns.active',
            'survey.campaign-audiences.preview',
            'survey.participants.invitation-token.rotate',
            'survey.analytics.measurements.run',
            'survey.analytics.measurement-runs.index',
            'survey.analytics.campaign-summary',
            'survey.analytics.daily-response-statistics',
        ] as $name) {
            $route = Route::getRoutes()->getByName($name);
            self::assertNotNull($route, "Route {$name} belum terdaftar.");
            self::assertContains('auth:api', $route->gatherMiddleware());
        }

        $resume = Route::getRoutes()->getByName('survey.public.responses.resume');
        self::assertNotNull($resume);
        self::assertNotContains('auth:api', $resume->gatherMiddleware());
        self::assertContains('throttle:survey-public', $resume->gatherMiddleware());

        foreach (['survey.me.campaigns.index', 'survey.me.responses.start'] as $name) {
            $route = Route::getRoutes()->getByName($name);
            self::assertNotNull($route);
            self::assertContains('auth:api', $route->gatherMiddleware());
            self::assertNotContains('throttle:survey-public', $route->gatherMiddleware());
        }
    }

    public function test_sensitive_hashes_and_raw_relations_are_not_serialized(): void
    {
        $request = Request::create('/');

        $campaign = new SurveyCampaign(['access_code_hash' => 'secret-hash']);
        $participant = new SurveyParticipant([
            'contact_hash' => 'contact-hash',
            'invitation_token_hash' => 'invitation-hash',
        ]);
        $response = new SurveyResponse([
            'idempotency_key_hash' => 'idempotency-hash',
            'resume_token_hash' => 'resume-hash',
        ]);

        $payload = [
            ...SurveyCampaignResource::make($campaign)->resolve($request),
            ...SurveyParticipantResource::make($participant)->resolve($request),
            ...SurveyResponseResource::make($response)->resolve($request),
        ];

        foreach ([
            'access_code_hash', 'contact_hash', 'invitation_token_hash',
            'idempotency_key_hash', 'resume_token_hash', 'createdBy',
            'updatedBy', 'campaignId', 'iamUserId',
            'respondent_snapshot', 'profile_snapshot',
        ] as $forbidden) {
            self::assertArrayNotHasKey($forbidden, $payload);
        }
    }

    public function test_public_secrets_are_documented_as_write_only(): void
    {
        self::assertTrue(StartPublicResponseRequest::openApiSchema()['properties']['invitation_token']['writeOnly']);
        self::assertTrue(StartPublicResponseRequest::openApiSchema()['properties']['access_code']['writeOnly']);
        self::assertTrue(SavePublicResponseRequest::openApiSchema()['properties']['resume_token']['writeOnly']);
        self::assertTrue(ResumePublicResponseRequest::openApiSchema()['properties']['resume_token']['writeOnly']);
    }

    public function test_identity_backed_models_use_incrementing_integer_keys(): void
    {
        foreach ([new SurveyCampaign, new SurveyParticipant, new SurveyResponse] as $model) {
            self::assertTrue($model->getIncrementing());
            self::assertSame('int', $model->getKeyType());
        }
    }

    public function test_weighted_scoring_applies_question_and_dimension_weights(): void
    {
        $score = (new SurveyScoringService)->aggregate(collect([
            (object) ['score_percentage' => 100, 'question_weight' => 2, 'dimension_weight' => 3],
            (object) ['score_percentage' => 0, 'question_weight' => 1, 'dimension_weight' => 1],
        ]), 'weighted_percentage');

        self::assertSame(6.0, $score['raw_score']);
        self::assertSame(7.0, $score['maximum_score']);
        self::assertSame(85.71, $score['index_percentage']);
        self::assertSame(2, $score['scorable_count']);
    }
}
