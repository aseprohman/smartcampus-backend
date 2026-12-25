<?php

namespace Tests\Feature\HR;

use App\Modules\HR\Application\DTO\Payroll\Workflow\PayrollCommandData;
use App\Modules\HR\Application\Services\Payroll\Workflow\PayrollWorkflowService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PayrollWorkflowServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_create_and_calculate_commands_are_persisted_idempotently(): void
    {
        $period = DB::table('hr_payroll_periods')
            ->whereIn('status', ['draft', 'open', 'processing'])
            ->orderByDesc('id')
            ->first();

        if ($period === null) {
            self::markTestSkipped('No mutable payroll period is available in the local MVP dataset.');
        }
        $actorId = DB::table('iam_users')->whereNull('deleted_at')->orderBy('id')->value('id');
        if ($actorId === null) {
            self::markTestSkipped('No IAM actor is available in the local dataset.');
        }
        $actorId = (string) $actorId;

        $workflow = app(PayrollWorkflowService::class);
        $createKey = 'test-create-'.Str::uuid();
        $create = new PayrollCommandData(idempotencyKey: $createKey, notes: 'Contract integration test');

        $first = $workflow->createRun((int) $period->id, $create, $actorId);
        $second = $workflow->createRun((int) $period->id, $create, $actorId);

        self::assertSame($first['result']['run_id'], $second['result']['run_id']);
        self::assertSame('succeeded', $first['status']);
        self::assertSame('draft', $first['result']['status']);

        $calculateKey = 'test-calculate-'.Str::uuid();
        $summary = $workflow->calculateRun(
            (int) $first['result']['run_id'],
            new PayrollCommandData(idempotencyKey: $calculateKey),
            $actorId,
        );

        self::assertSame('needs_review', $summary['result']['status']);
        self::assertGreaterThan(0, (int) $summary['result']['employee_count']);
        $this->assertDatabaseHas('hr_payroll_workflow_commands', [
            'idempotency_key' => $calculateKey,
            'command' => 'calculate',
            'status' => 'succeeded',
        ]);

        $blockingExceptions = DB::table('hr_payroll_exceptions')
            ->where('run_id', $first['result']['run_id'])
            ->where('severity', 'blocking')
            ->where('status', 'open')
            ->pluck('id');
        foreach ($blockingExceptions as $exceptionId) {
            $workflow->resolveException(
                (int) $exceptionId,
                'waived',
                new PayrollCommandData(idempotencyKey: 'test-waive-'.Str::uuid(), notes: 'Integration test waiver'),
                $actorId,
            );
        }

        $workflow->transitionRun((int) $first['result']['run_id'], 'verify', new PayrollCommandData(idempotencyKey: 'test-verify-'.Str::uuid()), $actorId);
        $workflow->transitionRun((int) $first['result']['run_id'], 'approve', new PayrollCommandData(idempotencyKey: 'test-approve-'.Str::uuid()), $actorId);
        $finalized = $workflow->transitionRun((int) $first['result']['run_id'], 'finalize', new PayrollCommandData(idempotencyKey: 'test-finalize-'.Str::uuid()), $actorId);

        self::assertSame('finalized', $finalized['result']['status']);
        $journal = DB::table('hr_payroll_journal_batches')->where('run_id', $first['result']['run_id'])->where('journal_type', 'payroll')->first();
        self::assertNotNull($journal);
        self::assertSame('ready', $journal->status);
        self::assertSame((float) $journal->total_debit, (float) $journal->total_credit);

        $workflow->postJournal((int) $journal->id, new PayrollCommandData(idempotencyKey: 'test-post-'.Str::uuid()), $actorId);
        $reversed = $workflow->reverseJournal(
            (int) $journal->id,
            new PayrollCommandData(idempotencyKey: 'test-reverse-'.Str::uuid(), notes: 'Integration test reversal'),
            $actorId,
        );

        self::assertSame('reversed', $reversed['result']['status']);
        $this->assertDatabaseHas('hr_payroll_journal_batches', [
            'id' => $reversed['result']['reversal_batch_id'],
            'journal_type' => 'reversal',
            'status' => 'posted',
        ]);
    }
}
