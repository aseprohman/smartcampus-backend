<?php

namespace Tests\Unit\Modules\Survey;

use App\Modules\Survey\Presentation\Http\Requests\Version\SyncVersionQuestionsRequest;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class SurveyQuestionSyncContractTest extends TestCase
{
    public function test_question_bank_uses_the_survey_permission_boundary(): void
    {
        $route = Route::getRoutes()->getByName('survey.instrument-versions.question-bank');

        self::assertNotNull($route);
        self::assertContains('permission:survey.instrument_versions.show', $route->gatherMiddleware());
    }

    public function test_instrument_options_uses_the_instrument_version_authoring_boundary(): void
    {
        $route = Route::getRoutes()->getByName('survey.instrument-versions.instrument-options');

        self::assertNotNull($route);
        self::assertContains('permission:survey.instrument_versions.index', $route->gatherMiddleware());
    }

    public function test_sync_accepts_an_empty_composition(): void
    {
        self::assertFalse(Validator::make(['items' => []], (new SyncVersionQuestionsRequest)->rules())->fails());
    }

    public function test_sync_accepts_new_question_options_and_negative_scores(): void
    {
        $payload = ['items' => [[
            'question_type' => 'single_choice',
            'question_text' => 'Bagaimana pengalaman Anda?',
            'dimension_id' => 1,
            'sequence' => 1,
            'weight' => 2,
            'options' => [
                ['option_text' => 'Buruk', 'sequence' => 1, 'score_percentage' => -25],
                ['option_text' => 'Baik', 'sequence' => 2, 'score_percentage' => 100],
            ],
        ]]];

        self::assertFalse(Validator::make($payload, (new SyncVersionQuestionsRequest)->rules())->fails());
    }

    public function test_new_question_requires_text_and_valid_option_score(): void
    {
        $payload = ['items' => [[
            'question_type' => 'single_choice',
            'sequence' => 1,
            'options' => [['option_text' => 'Tidak valid', 'sequence' => 1, 'score_percentage' => 101]],
        ]]];

        $validator = Validator::make($payload, (new SyncVersionQuestionsRequest)->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('items.0.question_text', $validator->errors()->toArray());
        self::assertArrayHasKey('items.0.options.0.score_percentage', $validator->errors()->toArray());
    }

    public function test_new_choice_question_requires_at_least_two_options(): void
    {
        $request = SyncVersionQuestionsRequest::create('/', 'PUT', ['items' => [[
            'question_type' => 'single_choice',
            'question_text' => 'Pertanyaan tanpa opsi',
            'dimension_id' => 1,
            'sequence' => 1,
        ]]]);
        $request->setContainer($this->app)->setRedirector($this->app['redirect']);

        $validator = Validator::make($request->all(), $request->rules());
        $request->withValidator($validator);

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('items.0.options', $validator->errors()->toArray());
    }

    public function test_every_composed_question_must_be_mapped_to_a_dimension(): void
    {
        $validator = Validator::make(['items' => [[
            'question_id' => 10,
            'sequence' => 1,
        ]]], (new SyncVersionQuestionsRequest)->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('items.0.dimension_id', $validator->errors()->toArray());
    }
}
