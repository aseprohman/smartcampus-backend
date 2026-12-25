<?php

namespace Tests\Feature\Modules\Survey;

use App\Modules\Survey\Application\Actions\Analytics\RunSurveyMeasurementAction;
use App\Modules\Survey\Application\Actions\Audience\ManageSurveyParticipantInvitationAction;
use App\Modules\Survey\Application\Actions\Audience\MaterializeSurveyAudienceAction;
use App\Modules\Survey\Application\Actions\Response\SurveyResponseWorkflowAction;
use App\Modules\Survey\Application\Actions\Version\CloneSurveyInstrumentVersionAction;
use App\Modules\Survey\Application\Queries\Response\GetMySurveysQuery;
use App\Modules\Survey\Application\Queries\Response\GetPublicSurveyFormQuery;
use App\Modules\Survey\Application\Queries\Response\GetPublicSurveyResumeQuery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class SurveyPublicWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_anonymous_public_response_can_start_idempotently_resume_autosave_and_submit(): void
    {
        $sourceQuestionId = (int) DB::table('lms_question')->value('id');
        self::assertGreaterThan(0, $sourceQuestionId, 'Fixture bank soal LMS lokal diperlukan.');

        $instrumentId = DB::table('survey_instrument')->insertGetId([
            'uid' => (string) Str::uuid(), 'code' => 'test_'.Str::lower(Str::random(8)),
            'name' => 'Contract Test Instrument', 'status' => 'active', 'created_at' => now(),
        ]);
        $versionId = DB::table('survey_instrument_version')->insertGetId([
            'uid' => (string) Str::uuid(), 'instrument_id' => $instrumentId, 'version_no' => 1,
            'title' => 'Contract Test Version', 'status' => 'draft', 'scoring_method' => 'mean',
            'settings' => '{}', 'created_at' => now(),
        ]);
        $questionId = DB::table('survey_version_question')->insertGetId([
            'instrument_version_id' => $versionId, 'source_question_id' => $sourceQuestionId,
            'question_type' => 'short_answer', 'question_text' => 'Apa pendapat Anda?',
            'metadata' => '{}', 'sequence' => 1, 'is_required' => true, 'weight' => 1,
            'reverse_scored' => false, 'created_at' => now(),
        ]);
        $campaignUid = (string) Str::uuid();
        DB::table('survey_campaign')->insert([
            'uid' => $campaignUid, 'instrument_version_id' => $versionId,
            'code' => 'TEST.'.Str::upper(Str::random(8)), 'name' => 'Contract Test Campaign',
            'status' => 'active', 'access_mode' => 'public', 'anonymity_mode' => 'anonymous',
            'opens_at' => now()->subHour(), 'closes_at' => now()->addHour(), 'allow_resume' => true,
            'max_responses_per_participant' => 1, 'min_sample_size' => 5, 'settings' => '{}',
            'activated_at' => now(), 'created_at' => now(),
        ]);

        $workflow = $this->app->make(SurveyResponseWorkflowAction::class);
        $idempotencyKey = 'test-idempotency-'.Str::random(24);
        $started = $workflow->start($campaignUid, $idempotencyKey, null, null, 'community', 'id-ID');
        self::assertSame('in_progress', $started['status']);
        self::assertSame(64, strlen($started['resume_token']));
        $repeated = $workflow->start($campaignUid, $idempotencyKey, null, null, 'community', 'id-ID');
        self::assertSame($started, $repeated);

        $saved = $workflow->save($started['response_uid'], $started['resume_token'], 1, [[
            'question_id' => $questionId, 'value_text' => 'Baik',
        ]], false);
        self::assertSame(2, $saved['row_version']);

        $form = $this->app->make(GetPublicSurveyFormQuery::class)->execute($campaignUid);
        self::assertFalse($form['campaign']['requires_access_code']);
        self::assertCount(1, $form['questions']);

        $resumed = $this->app->make(GetPublicSurveyResumeQuery::class)
            ->execute($started['response_uid'], $started['resume_token']);
        self::assertSame(2, $resumed['response']['row_version']);
        self::assertSame('Baik', $resumed['response']['answers'][0]['value_text']);

        $submitted = $workflow->save($started['response_uid'], $started['resume_token'], 2, [], true);
        self::assertSame('submitted', $submitted['status']);
        self::assertNull(DB::table('survey_response')->where('uid', $started['response_uid'])->value('resume_token_hash'));
    }

    public function test_custom_authoring_and_invitation_actions_are_operational(): void
    {
        $sourceQuestionId = (int) DB::table('lms_question')->value('id');
        $instrumentId = DB::table('survey_instrument')->insertGetId([
            'uid' => (string) Str::uuid(), 'code' => 'test_'.Str::lower(Str::random(8)),
            'name' => 'Operational Test Instrument', 'status' => 'active', 'created_at' => now(),
        ]);
        $versionId = DB::table('survey_instrument_version')->insertGetId([
            'uid' => (string) Str::uuid(), 'instrument_id' => $instrumentId, 'version_no' => 1,
            'title' => 'Operational Version', 'status' => 'draft', 'scoring_method' => 'mean',
            'settings' => '{}', 'created_at' => now(),
        ]);
        $dimensionId = DB::table('survey_dimension')->insertGetId([
            'instrument_version_id' => $versionId, 'code' => 'service', 'name' => 'Service',
            'weight' => 1, 'sequence' => 1, 'metadata' => '{}', 'created_at' => now(),
        ]);
        DB::table('survey_version_question')->insert([
            'instrument_version_id' => $versionId, 'dimension_id' => $dimensionId,
            'source_question_id' => $sourceQuestionId, 'question_type' => 'short_answer',
            'question_text' => 'Masukan', 'metadata' => '{}', 'sequence' => 1,
            'is_required' => true, 'weight' => 1, 'reverse_scored' => false, 'created_at' => now(),
        ]);

        $clone = $this->app->make(CloneSurveyInstrumentVersionAction::class)->execute($versionId, null);
        self::assertSame(2, $clone->version_no);
        self::assertSame(1, DB::table('survey_dimension')->where('instrument_version_id', $clone->id)->count());
        self::assertSame(1, DB::table('survey_version_question')->where('instrument_version_id', $clone->id)->count());

        $campaignId = DB::table('survey_campaign')->insertGetId([
            'uid' => (string) Str::uuid(), 'instrument_version_id' => $versionId,
            'code' => 'TEST.'.Str::upper(Str::random(8)), 'name' => 'Invitation Test Campaign',
            'status' => 'draft', 'access_mode' => 'invitation', 'anonymity_mode' => 'confidential',
            'opens_at' => now()->addHour(), 'closes_at' => now()->addDays(2), 'allow_resume' => true,
            'max_responses_per_participant' => 1, 'min_sample_size' => 5, 'settings' => '{}', 'created_at' => now(),
        ]);
        $audienceId = DB::table('survey_campaign_audience')->insertGetId([
            'campaign_id' => $campaignId, 'code' => 'community', 'name' => 'Community',
            'respondent_type' => 'community', 'selection_mode' => 'list', 'criteria' => '{}',
            'is_active' => true, 'created_at' => now(),
        ]);
        DB::table('survey_campaign_target')->insert([
            'campaign_id' => $campaignId, 'instrument_version_id' => $versionId,
            'dimension_id' => $dimensionId, 'code' => 'invalid_formula', 'name' => 'Invalid formula',
            'metric' => 'custom', 'comparison_operator' => 'gte', 'target_value' => 75,
            'weight' => 1, 'parameters' => json_encode(['formula' => 'raw_sql'], JSON_THROW_ON_ERROR),
            'is_active' => true, 'created_at' => now(),
        ]);

        try {
            $this->app->make(RunSurveyMeasurementAction::class)->execute($campaignId, null);
            self::fail('Formula custom di luar allowlist seharusnya ditolak.');
        } catch (\InvalidArgumentException) {
            self::assertSame(
                'failed',
                DB::table('survey_measurement_run')->where('campaign_id', $campaignId)->value('status'),
            );
        }

        $items = [['respondent_type' => 'community', 'contact' => 'person@example.test', 'profile_snapshot' => ['name' => 'Person']]];
        $audience = $this->app->make(MaterializeSurveyAudienceAction::class);
        self::assertSame(1, $audience->preview($audienceId, $items)['eligible_count']);
        $materialized = $audience->execute($audienceId, $items);
        self::assertSame(1, $materialized['created_count']);
        self::assertSame(1, $audience->preview($audienceId, $items)['duplicate_count']);
        self::assertSame(1, $audience->execute($audienceId, $items)['skipped_count']);

        $participantId = (int) DB::table('survey_participant')->where('campaign_id', $campaignId)->value('id');
        $invitations = $this->app->make(ManageSurveyParticipantInvitationAction::class);
        self::assertSame(64, strlen($invitations->rotateToken($participantId)['invitation_token']));
        self::assertSame('revoked', $invitations->revoke($participantId)['invitation_status']);
    }

    public function test_authenticated_user_can_only_start_an_assigned_survey_without_raw_invitation_token(): void
    {
        $iamUserId = (int) DB::table('iam_users')->where('status', 'active')->value('id');
        self::assertGreaterThan(0, $iamUserId);
        $sourceQuestionId = (int) DB::table('lms_question')->value('id');
        $instrumentId = DB::table('survey_instrument')->insertGetId([
            'uid' => (string) Str::uuid(), 'code' => 'test_'.Str::lower(Str::random(8)),
            'name' => 'My Survey Instrument', 'status' => 'active', 'created_at' => now(),
        ]);
        $versionId = DB::table('survey_instrument_version')->insertGetId([
            'uid' => (string) Str::uuid(), 'instrument_id' => $instrumentId, 'version_no' => 1,
            'title' => 'My Survey Version', 'status' => 'published', 'scoring_method' => 'none',
            'settings' => '{}', 'published_by' => $iamUserId, 'published_at' => now(), 'created_at' => now(),
        ]);
        DB::table('survey_version_question')->insert([
            'instrument_version_id' => $versionId, 'source_question_id' => $sourceQuestionId,
            'question_type' => 'short_answer', 'question_text' => 'Masukan Anda', 'metadata' => '{}',
            'sequence' => 1, 'is_required' => true, 'weight' => 1, 'reverse_scored' => false,
            'created_at' => now(),
        ]);
        $campaignId = DB::table('survey_campaign')->insertGetId([
            'uid' => (string) Str::uuid(), 'instrument_version_id' => $versionId,
            'code' => 'TEST.'.Str::upper(Str::random(8)), 'name' => 'Survey Saya',
            'status' => 'active', 'access_mode' => 'invitation', 'anonymity_mode' => 'confidential',
            'opens_at' => now()->subHour(), 'closes_at' => now()->addDays(2), 'allow_resume' => true,
            'max_responses_per_participant' => 1, 'min_sample_size' => 1, 'settings' => '{}',
            'activated_at' => now(), 'created_at' => now(),
        ]);
        $audienceId = DB::table('survey_campaign_audience')->insertGetId([
            'campaign_id' => $campaignId, 'code' => 'student', 'name' => 'Mahasiswa',
            'respondent_type' => 'student', 'source_type' => 'iam.role', 'selection_mode' => 'list',
            'criteria' => '{}', 'is_active' => true, 'created_at' => now(),
        ]);
        $participantUid = (string) Str::uuid();
        DB::table('survey_participant')->insert([
            'uid' => $participantUid, 'campaign_id' => $campaignId, 'audience_id' => $audienceId,
            'respondent_type' => 'student',
            'iam_user_id' => $iamUserId, 'subject_type' => 'iam_user', 'subject_key' => (string) $iamUserId,
            'invitation_status' => 'sent', 'profile_snapshot' => '{}', 'invited_at' => now(),
            'expires_at' => now()->addDays(2), 'created_at' => now(),
        ]);

        $inbox = $this->app->make(GetMySurveysQuery::class)->execute($iamUserId);
        self::assertSame(1, $inbox['summary']['available']);
        self::assertSame($participantUid, $inbox['items'][0]['participant_uid']);

        $workflow = $this->app->make(SurveyResponseWorkflowAction::class);
        $started = $workflow->startForParticipant($participantUid, $iamUserId, 'id-ID');
        self::assertSame(64, strlen($started['resume_token']));
        self::assertSame('in_progress', $started['status']);

        $resumed = $workflow->startForParticipant($participantUid, $iamUserId, 'id-ID');
        self::assertSame($started['response_uid'], $resumed['response_uid']);
        self::assertNotSame($started['resume_token'], $resumed['resume_token']);

        $this->expectException(\InvalidArgumentException::class);
        $workflow->startForParticipant($participantUid, $iamUserId + 999999, 'id-ID');
    }
}
