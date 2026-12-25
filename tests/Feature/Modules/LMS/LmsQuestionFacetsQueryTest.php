<?php

namespace Tests\Feature\Modules\LMS;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\LMS\Application\Repositories\Assessment\EloquentLmsQuestionRepository;
use App\Modules\LMS\Infrastructure\Eloquent\Assessment\LmsQuestion;
use App\Modules\LMS\Presentation\Http\Requests\Assessment\IndexQuestionRequest;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

final class LmsQuestionFacetsQueryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_used_query_string_false_is_normalized_for_facets_validation(): void
    {
        $request = IndexQuestionRequest::create(
            '/api/lms/assessment/question/facets',
            'GET',
            ['used' => 'false'],
        );
        $request->setContainer($this->app);
        $request->setRedirector($this->app->make('redirect'));

        $request->validateResolved();

        self::assertFalse($request->validated('used'));
        self::assertFalse($request->toData()->filters['used']);
    }

    public function test_owner_facets_keep_visibility_columns_unambiguous_after_user_join(): void
    {
        $user = new IamUsers;
        $user->uid = (string) Str::uuid();
        $user->username = 'question-owner-'.Str::lower(Str::random(8));
        $user->email = Str::lower(Str::random(8)).'@example.test';
        $user->password_hash = 'test-hash';
        $user->status = 'active';
        $user->user_type = 'user';
        $user->is_system = false;
        $user->is_assignable = true;
        $user->must_change_password = false;
        $user->save();

        $question = new LmsQuestion;
        $question->question_type = 'multiple_choice';
        $question->question_text = 'Pertanyaan regression test facets?';
        $question->default_score = 1;
        $question->difficulty = 'medium';
        $question->status = 'published';
        $question->metadata = [];
        $question->created_by = $user->getKey();
        $question->save();

        $facets = app(EloquentLmsQuestionRepository::class)->facets([
            'filters' => [
                'visible_to_actor_id' => $user->getKey(),
                'created_by' => $user->getKey(),
            ],
        ]);

        self::assertGreaterThanOrEqual(1, $facets['total']);
        self::assertTrue(collect($facets['owners'])->contains(
            static fn (array $owner): bool => $owner['id'] === (int) $user->getKey(),
        ));
    }
}
