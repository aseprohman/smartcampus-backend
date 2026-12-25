<?php

namespace Tests\Feature\HR;

use App\Modules\HR\Infrastructure\Eloquent\Payroll\Employee\HrPayrollBankAccounts;
use App\Modules\HR\Infrastructure\Eloquent\Payroll\Finance\HrPayrollPayments;
use App\Modules\HR\Infrastructure\Eloquent\Payroll\Finance\HrPayrollPayslips;
use App\Modules\HR\Infrastructure\Eloquent\Payroll\Process\HrPayrollRuns;
use App\Modules\HR\Infrastructure\Eloquent\Payroll\Process\HrPayrollSourceSnapshots;
use App\Modules\HR\Presentation\Http\Resources\Payroll\Employee\HrPayrollBankAccountsResource;
use App\Modules\HR\Presentation\Http\Resources\Payroll\Finance\HrPayrollPaymentsResource;
use App\Modules\HR\Presentation\Http\Resources\Payroll\Finance\HrPayrollPayslipsResource;
use App\Modules\HR\Presentation\Http\Resources\Payroll\Process\HrPayrollRunsResource;
use App\Modules\HR\Presentation\Http\Resources\Payroll\Process\HrPayrollSourceSnapshotsResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class PayrollEndpointContractTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> */
    public static function reportingRoutes(): iterable
    {
        yield 'dashboard' => ['hr.payroll.dashboard', 'api/hr/payroll/dashboard', 'hr.payroll.dashboard'];
        yield 'employment readiness' => ['hr.payroll.employment-readiness', 'api/hr/payroll/employment-readiness', 'hr.payroll.employment_readiness'];
        yield 'teaching summary' => ['hr.payroll.teaching-summary', 'api/hr/payroll/teaching-summary', 'hr.payroll.teaching_summary'];
        yield 'run employees' => ['hr.payroll.run-employees', 'api/hr/payroll/reports/run-employees', 'hr.payroll.reports.run_employees'];
        yield 'runs' => ['hr.payroll.runs', 'api/hr/payroll/reports/runs', 'hr.payroll.reports.runs'];
        yield 'periods' => ['hr.payroll.periods', 'api/hr/payroll/reports/periods', 'hr.payroll.reports.periods'];
        yield 'components' => ['hr.payroll.components', 'api/hr/payroll/reports/components', 'hr.payroll.reports.components'];
        yield 'unit costs' => ['hr.payroll.unit-costs', 'api/hr/payroll/reports/unit-costs', 'hr.payroll.reports.unit_costs'];
        yield 'reconciliation' => ['hr.payroll.reconciliation', 'api/hr/payroll/reports/reconciliation', 'hr.payroll.reports.reconciliation'];
        yield 'exceptions' => ['hr.payroll.exceptions', 'api/hr/payroll/reports/exceptions', 'hr.payroll.reports.exceptions'];
        yield 'monthly trend' => ['hr.payroll.monthly', 'api/hr/payroll/trends/monthly', 'hr.payroll.trends.monthly'];
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function workflowRoutes(): iterable
    {
        yield 'create run' => ['hr.payroll.periods.runs.store', 'api/hr/payroll/periods/{payrollPeriodId}/runs', 'hr.payroll.runs.create'];
        yield 'calculate run' => ['hr.payroll.runs.calculate', 'api/hr/payroll/runs/{payrollRunId}/calculate', 'hr.payroll.runs.calculate'];
        yield 'verify run' => ['hr.payroll.runs.verify', 'api/hr/payroll/runs/{payrollRunId}/verify', 'hr.payroll.runs.verify'];
        yield 'approve run' => ['hr.payroll.runs.approve', 'api/hr/payroll/runs/{payrollRunId}/approve', 'hr.payroll.runs.approve'];
        yield 'finalize run' => ['hr.payroll.runs.finalize', 'api/hr/payroll/runs/{payrollRunId}/finalize', 'hr.payroll.runs.finalize'];
        yield 'post journal' => ['hr.payroll.journal-batches.post', 'api/hr/payroll/journal-batches/{payrollJournalBatchId}/post', 'hr.payroll.journal_batches.post'];
        yield 'reverse journal' => ['hr.payroll.journal-batches.reverse', 'api/hr/payroll/journal-batches/{payrollJournalBatchId}/reverse', 'hr.payroll.journal_batches.reverse'];
        yield 'submit payment batch' => ['hr.payroll.payment-batches.submit', 'api/hr/payroll/payment-batches/{payrollPaymentBatchId}/submit', 'hr.payroll.payment_batches.submit'];
        yield 'complete payment' => ['hr.payroll.payments.complete', 'api/hr/payroll/payments/{payrollPaymentId}/complete', 'hr.payroll.payments.complete'];
        yield 'approve variable input' => ['hr.payroll.variable-inputs.approve', 'api/hr/payroll/variable-inputs/{payrollVariableInputId}/approve', 'hr.payroll.variable_inputs.approve'];
        yield 'approve adjustment' => ['hr.payroll.adjustments.approve', 'api/hr/payroll/adjustments/{payrollAdjustmentId}/approve', 'hr.payroll.adjustments.approve'];
        yield 'resolve exception' => ['hr.payroll.exceptions.resolve', 'api/hr/payroll/exceptions/{payrollExceptionId}/resolve', 'hr.payroll.exceptions.resolve'];
        yield 'publish payslip' => ['hr.payroll.payslips.publish', 'api/hr/payroll/payslips/{payrollPayslipId}/publish', 'hr.payroll.payslips.publish'];
    }

    #[DataProvider('reportingRoutes')]
    public function test_reporting_routes_are_query_only_and_permission_protected(
        string $routeName,
        string $uri,
        string $permission,
    ): void {
        $route = Route::getRoutes()->getByName($routeName);

        self::assertNotNull($route);
        self::assertSame($uri, $route->uri());
        self::assertContains('GET', $route->methods());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:'.$permission, $route->gatherMiddleware());
    }

    #[DataProvider('workflowRoutes')]
    public function test_workflow_routes_are_command_only_and_permission_protected(
        string $routeName,
        string $uri,
        string $permission,
    ): void {
        $route = Route::getRoutes()->getByName($routeName);

        self::assertNotNull($route);
        self::assertSame($uri, $route->uri());
        self::assertContains('POST', $route->methods());
        self::assertNotContains('GET', $route->methods());
        self::assertContains('auth:api', $route->gatherMiddleware());
        self::assertContains('permission:'.$permission, $route->gatherMiddleware());
    }

    public function test_sensitive_payroll_internals_are_not_serialized(): void
    {
        $request = Request::create('/api/hr/payroll', 'GET');

        $bank = new HrPayrollBankAccounts([
            'account_no_fingerprint' => 'private-fingerprint',
            'account_no_last4' => '1234',
        ]);
        $snapshot = new HrPayrollSourceSnapshots(['snapshot_key' => 'private-key', 'payload_json' => ['private' => true]]);
        $run = new HrPayrollRuns(['idempotency_key' => 'private-idempotency']);
        $payment = new HrPayrollPayments(['response_payload' => ['private' => true]]);
        $payslip = new HrPayrollPayslips(['checksum' => str_repeat('a', 64)]);

        self::assertArrayNotHasKey('account_no_fingerprint', HrPayrollBankAccountsResource::make($bank)->resolve($request));
        self::assertSame('•••• 1234', HrPayrollBankAccountsResource::make($bank)->resolve($request)['account_no_masked']);
        self::assertArrayNotHasKey('payload_json', HrPayrollSourceSnapshotsResource::make($snapshot)->resolve($request));
        self::assertArrayNotHasKey('snapshot_key', HrPayrollSourceSnapshotsResource::make($snapshot)->resolve($request));
        self::assertArrayNotHasKey('idempotency_key', HrPayrollRunsResource::make($run)->resolve($request));
        self::assertArrayNotHasKey('response_payload', HrPayrollPaymentsResource::make($payment)->resolve($request));
        self::assertArrayNotHasKey('checksum', HrPayrollPayslipsResource::make($payslip)->resolve($request));
    }
}
