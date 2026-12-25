<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Seed demonstrasi HR Payroll.
 *
 * Tidak didaftarkan pada DatabaseSeeder agar tidak pernah berjalan otomatis.
 * Data memakai prefix/kode MVP dan bukan konfigurasi pajak/BPJS produksi.
 */
final class HrPayrollMvpSeeder extends Seeder
{
    private const EFFECTIVE_FROM = '2026-01-01';

    public function run(): void
    {
        $this->guardExecution();
        $this->assertSchema();

        DB::transaction(function (): void {
            $now = CarbonImmutable::now();
            $actorId = DB::table('iam_users')->whereNull('deleted_at')->orderBy('id')->value('id');

            $this->seedPayGroups($actorId, $now);
            $this->seedGrades($actorId, $now);
            $this->seedComponents($actorId, $now);
            $this->seedRates($actorId, $now);
            $this->seedPolicies($actorId, $now);
            $this->seedStatutoryExamples($actorId, $now);
            $this->seedEmployees($actorId, $now);
            $this->seedTeachingProjection($actorId, $now);
            $this->seedVariableInputs($actorId, $now);
            $this->seedDemoRuns($actorId, $now);
            $this->seedDemoDisbursement($actorId, $now);
        });
    }

    private function guardExecution(): void
    {
        $allowedEnvironment = app()->environment(['local', 'testing', 'development']);
        $explicitlyAllowed = filter_var(
            env('HR_PAYROLL_MVP_SEED_ALLOWED', false),
            FILTER_VALIDATE_BOOL,
        );

        if (! $allowedEnvironment && ! $explicitlyAllowed) {
            throw new RuntimeException(
                'HrPayrollMvpSeeder ditolak. Set HR_PAYROLL_MVP_SEED_ALLOWED=true secara eksplisit untuk environment ini.'
            );
        }
    }

    private function assertSchema(): void
    {
        $required = [
            'dosen_staff',
            'hr_biodata',
            'iam_users',
            'hr_payroll_pay_groups',
            'hr_payroll_grades',
            'hr_payroll_employment_contracts',
            'hr_payroll_bank_accounts',
            'hr_payroll_statutory_profiles',
            'hr_payroll_components',
            'hr_payroll_component_rates',
            'hr_payroll_employee_components',
            'hr_payroll_policy_versions',
            'hr_payroll_statutory_parameters',
            'hr_payroll_teaching_assignments',
            'hr_payroll_teaching_realizations',
            'hr_payroll_variable_inputs',
            'hr_payroll_periods',
            'hr_payroll_runs',
            'hr_payroll_source_snapshots',
            'hr_payroll_run_employees',
            'hr_payroll_run_lines',
            'hr_payroll_adjustments',
            'hr_payroll_approvals',
            'hr_payroll_journal_batches',
            'hr_payroll_journal_lines',
            'hr_payroll_payment_batches',
            'hr_payroll_payments',
            'hr_payroll_payslips',
        ];

        $missing = array_values(array_filter(
            $required,
            static fn (string $table): bool => ! Schema::hasTable($table),
        ));

        if ($missing !== []) {
            throw new RuntimeException('Schema HR Payroll belum lengkap: '.implode(', ', $missing));
        }
    }

    private function seedPayGroups(?int $actorId, CarbonImmutable $now): void
    {
        $groups = [
            ['code' => 'DOSEN-TETAP', 'name' => 'Dosen Tetap', 'frequency' => 'monthly'],
            ['code' => 'DOSEN-LB', 'name' => 'Dosen Luar Biasa / Eksternal', 'frequency' => 'monthly'],
            ['code' => 'STAFF', 'name' => 'Staf Kantor dan Tata Usaha', 'frequency' => 'monthly'],
        ];

        foreach ($groups as $group) {
            DB::table('hr_payroll_pay_groups')->updateOrInsert(
                ['code' => $group['code']],
                [
                    ...$group,
                    'cutoff_rule' => json_encode(['day' => 23, 'timezone' => 'Asia/Jakarta'], JSON_THROW_ON_ERROR),
                    'payment_day_rule' => json_encode(['day' => 27, 'move_if_holiday' => 'previous_workday'], JSON_THROW_ON_ERROR),
                    'is_active' => true,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ],
            );
        }
    }

    private function seedGrades(?int $actorId, CarbonImmutable $now): void
    {
        foreach ([
            ['code' => 'MVP-G1', 'name' => 'MVP Staff Junior', 'rank' => 10],
            ['code' => 'MVP-G2', 'name' => 'MVP Staff Senior', 'rank' => 20],
            ['code' => 'MVP-L1', 'name' => 'MVP Dosen', 'rank' => 30],
            ['code' => 'MVP-L2', 'name' => 'MVP Dosen Senior', 'rank' => 40],
        ] as $grade) {
            DB::table('hr_payroll_grades')->updateOrInsert(
                ['code' => $grade['code'], 'effective_from' => self::EFFECTIVE_FROM],
                [
                    ...$grade,
                    'effective_to' => null,
                    'is_active' => true,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ],
            );
        }
    }

    private function seedComponents(?int $actorId, CarbonImmutable $now): void
    {
        $components = [
            ['GAPOK', 'Gaji Pokok', 'earning', 'monthly', 'fixed', true, true, 10, '5101', '2101'],
            ['T_JAB_STR', 'Tunjangan Jabatan Struktural', 'earning', 'monthly', 'fixed', true, true, 20, '5102', '2101'],
            ['T_JAB_FUN', 'Tunjangan Jabatan Fungsional', 'earning', 'monthly', 'fixed', true, true, 30, '5103', '2101'],
            ['T_TRANSPORT', 'Tunjangan Transport', 'earning', 'monthly', 'fixed', true, false, 40, '5104', '2101'],
            ['T_MAKAN', 'Uang Makan', 'earning', 'daily', 'quantity_rate', true, false, 50, '5105', '2101'],
            ['T_KINERJA', 'Insentif Kinerja', 'earning', 'monthly', 'manual', true, false, 60, '5106', '2101'],
            ['HON_AJAR', 'Honor Mengajar', 'earning', 'semester', 'formula', true, false, 70, '5110', '2101'],
            ['HON_BIMBING', 'Honor Bimbingan', 'earning', 'event', 'quantity_rate', true, false, 80, '5111', '2101'],
            ['HON_UJI', 'Honor Penguji', 'earning', 'event', 'quantity_rate', true, false, 90, '5112', '2101'],
            ['LEMBUR', 'Upah Lembur', 'earning', 'monthly', 'quantity_rate', true, false, 100, '5120', '2101'],
            ['RAPEL', 'Rapel / Penyesuaian', 'earning', 'once', 'manual', true, false, 110, '5130', '2101'],
            ['PPH21', 'PPh Pasal 21', 'deduction', 'monthly', 'statutory', false, false, 500, '2101', '2201'],
            ['BPJS_KES', 'BPJS Kesehatan - Pekerja', 'deduction', 'monthly', 'statutory', false, false, 510, '2101', '2202'],
            ['BPJS_TK', 'BPJS Ketenagakerjaan - Pekerja', 'deduction', 'monthly', 'statutory', false, false, 520, '2101', '2203'],
            ['POT_ABSEN', 'Potongan Ketidakhadiran', 'deduction', 'monthly', 'quantity_rate', false, false, 530, '2101', '5190'],
        ];

        foreach ($components as $item) {
            [$code, $name, $kind, $frequency, $method, $taxable, $bpjsBasis, $sequence, $debit, $credit] = $item;
            DB::table('hr_payroll_components')->updateOrInsert(
                ['code' => $code, 'effective_from' => self::EFFECTIVE_FROM],
                [
                    'name' => $name,
                    'kind' => $kind,
                    'frequency' => $frequency,
                    'calculation_method' => $method,
                    'taxable' => $taxable,
                    'bpjs_basis' => $bpjsBasis,
                    'employer_borne' => false,
                    'sequence' => $sequence,
                    'rounding_rule' => json_encode(['mode' => 'half_up', 'precision' => 0], JSON_THROW_ON_ERROR),
                    'debit_account_code' => $debit,
                    'credit_account_code' => $credit,
                    'is_active' => true,
                    'effective_to' => null,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ],
            );
        }
    }

    private function seedRates(?int $actorId, CarbonImmutable $now): void
    {
        $componentIds = DB::table('hr_payroll_components')
            ->whereNull('deleted_at')
            ->pluck('id', 'code');
        $gradeIds = DB::table('hr_payroll_grades')
            ->whereIn('code', ['MVP-G1', 'MVP-G2', 'MVP-L1', 'MVP-L2'])
            ->pluck('id', 'code');

        $rates = [
            ['GAPOK', 'grade', $gradeIds['MVP-G1'] ?? null, 3500000, null, 'month', 10],
            ['GAPOK', 'grade', $gradeIds['MVP-G2'] ?? null, 4750000, null, 'month', 10],
            ['GAPOK', 'grade', $gradeIds['MVP-L1'] ?? null, 5000000, null, 'month', 10],
            ['GAPOK', 'grade', $gradeIds['MVP-L2'] ?? null, 6500000, null, 'month', 10],
            ['T_TRANSPORT', 'global', null, 500000, null, 'month', 100],
            ['T_MAKAN', 'global', null, 30000, null, 'day', 100],
            ['HON_AJAR', 'global', null, 500000, null, 'sks', 100],
            ['HON_BIMBING', 'global', null, 150000, null, 'student', 100],
            ['HON_UJI', 'global', null, 250000, null, 'event', 100],
            ['LEMBUR', 'global', null, 40000, null, 'hour', 100],
        ];

        foreach ($rates as [$code, $scopeType, $scopeId, $amount, $rate, $unit, $priority]) {
            $componentId = $componentIds[$code] ?? null;
            if ($componentId === null || ($scopeType !== 'global' && $scopeId === null)) {
                continue;
            }

            DB::table('hr_payroll_component_rates')->updateOrInsert(
                [
                    'component_id' => $componentId,
                    'scope_type' => $scopeType,
                    'scope_id' => $scopeId,
                    'effective_from' => self::EFFECTIVE_FROM,
                ],
                [
                    'amount' => $amount,
                    'rate' => $rate,
                    'unit' => $unit,
                    'formula_version' => $code === 'HON_AJAR' ? 'MVP-HYBRID-V1' : null,
                    'effective_to' => null,
                    'priority' => $priority,
                    'metadata' => json_encode(['seed' => 'hr-payroll-mvp'], JSON_THROW_ON_ERROR),
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                    'approved_by' => $actorId,
                    'approved_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ],
            );
        }
    }

    private function seedPolicies(?int $actorId, CarbonImmutable $now): void
    {
        $policies = [
            'MVP-HONOR-AJAR' => [
                'name' => 'MVP Honor Mengajar Hibrida',
                'inputs' => ['credits', 'lecturer_share', 'class_factor', 'realized_meetings', 'target_meetings', 'mandatory_credits'],
                'expression' => ['op' => 'multiply', 'args' => ['payable_credits', 'rate_per_credit', 'realization_ratio']],
            ],
            'MVP-STAFF-MONTHLY' => [
                'name' => 'MVP Payroll Staf Bulanan',
                'inputs' => ['base_salary', 'allowances', 'overtime', 'deductions'],
                'expression' => ['op' => 'subtract', 'args' => [['op' => 'sum', 'args' => ['base_salary', 'allowances', 'overtime']], 'deductions']],
            ],
            'MVP-PRORATION' => [
                'name' => 'MVP Prorata Hari Kerja',
                'inputs' => ['monthly_amount', 'paid_workdays', 'period_workdays'],
                'expression' => ['op' => 'multiply', 'args' => ['monthly_amount', ['op' => 'divide', 'args' => ['paid_workdays', 'period_workdays']]]],
            ],
        ];

        foreach ($policies as $code => $policy) {
            $expression = json_encode($policy['expression'], JSON_THROW_ON_ERROR);
            DB::table('hr_payroll_policy_versions')->updateOrInsert(
                ['policy_code' => $code, 'version' => 1],
                [
                    'name' => $policy['name'],
                    'description' => 'Kebijakan demonstrasi MVP; wajib direview sebelum produksi.',
                    'input_schema' => json_encode(['required' => $policy['inputs']], JSON_THROW_ON_ERROR),
                    'expression' => $expression,
                    'effective_from' => self::EFFECTIVE_FROM,
                    'effective_to' => null,
                    'status' => 'active',
                    'checksum' => hash('sha256', $code.'|1|'.$expression),
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                    'approved_by' => $actorId,
                    'approved_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ],
            );
        }
    }

    private function seedStatutoryExamples(?int $actorId, CarbonImmutable $now): void
    {
        // Angka berikut hanya untuk visual demo, sengaja tidak berstatus active.
        foreach ([
            ['type' => 'pph21_ter', 'category' => 'MVP-DEMO', 'employee_rate' => 0.025],
            ['type' => 'bpjs_health', 'category' => 'MVP-DEMO', 'employee_rate' => 0.01],
            ['type' => 'jht', 'category' => 'MVP-DEMO', 'employee_rate' => 0.02],
        ] as $parameter) {
            DB::table('hr_payroll_statutory_parameters')->updateOrInsert(
                [
                    'type' => $parameter['type'],
                    'version' => 'MVP-DEMO-1',
                    'category' => $parameter['category'],
                    'lower_bound' => 0,
                ],
                [
                    'upper_bound' => null,
                    'employee_rate' => $parameter['employee_rate'],
                    'employer_rate' => null,
                    'fixed_amount' => null,
                    'wage_cap' => null,
                    'effective_from' => self::EFFECTIVE_FROM,
                    'effective_to' => null,
                    'legal_reference' => 'DEMO ONLY - bukan parameter regulasi produksi',
                    'metadata' => json_encode(['demo_only' => true], JSON_THROW_ON_ERROR),
                    'status' => 'draft',
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                    'approved_by' => null,
                    'approved_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ],
            );
        }
    }

    private function seedEmployees(?int $actorId, CarbonImmutable $now): void
    {
        $this->ensureMinimumStaffPopulation($now);

        $lecturers = DB::table('dosen_staff')
            ->whereNull('deleted_at')
            ->where('is_dosen', true)
            ->orderBy('id')
            ->limit(50)
            ->get(['id', 'is_dosen', 'is_external', 'id_unit_kerja']);

        if ($lecturers->count() < 50) {
            throw new RuntimeException(sprintf(
                'Seed MVP membutuhkan 50 dosen existing, tetapi hanya ditemukan %d dosen_staff.is_dosen=true.',
                $lecturers->count(),
            ));
        }

        $staff = DB::table('dosen_staff')
            ->whereNull('deleted_at')
            ->where('is_dosen', false)
            ->orderByRaw("CASE WHEN nip LIKE 'MVP-STAFF-%' THEN 1 ELSE 0 END")
            ->orderBy('id')
            ->limit(20)
            ->get(['id', 'is_dosen', 'is_external', 'id_unit_kerja']);
        $employees = $lecturers->concat($staff)->values();

        $groups = DB::table('hr_payroll_pay_groups')->pluck('id', 'code');
        $grades = DB::table('hr_payroll_grades')
            ->whereIn('code', ['MVP-G1', 'MVP-G2', 'MVP-L1', 'MVP-L2'])
            ->pluck('id', 'code');
        $components = DB::table('hr_payroll_components')->pluck('id', 'code');

        foreach ($employees as $index => $employee) {
            $isLecturer = (bool) $employee->is_dosen;
            $isExternal = (bool) $employee->is_external;
            $groupCode = $isLecturer ? ($isExternal ? 'DOSEN-LB' : 'DOSEN-TETAP') : 'STAFF';
            $gradeCode = $isLecturer ? ($index % 2 === 0 ? 'MVP-L1' : 'MVP-L2') : ($index % 2 === 0 ? 'MVP-G1' : 'MVP-G2');
            $contractNo = 'MVP-PAY-'.str_pad((string) $employee->id, 6, '0', STR_PAD_LEFT);

            $hasOtherActiveContract = DB::table('hr_payroll_employment_contracts')
                ->where('dosen_staff_id', $employee->id)
                ->where('status', 'active')
                ->whereNull('end_date')
                ->whereNull('deleted_at')
                ->where('contract_no', '<>', $contractNo)
                ->exists();

            if ($hasOtherActiveContract) {
                continue;
            }

            DB::table('hr_payroll_employment_contracts')->updateOrInsert(
                ['contract_no' => $contractNo],
                [
                    'dosen_staff_id' => $employee->id,
                    'employment_category' => $isLecturer
                        ? ($isExternal ? 'lecturer_external' : 'lecturer_permanent')
                        : 'staff_permanent',
                    'pay_group_id' => $groups[$groupCode],
                    'grade_id' => $grades[$gradeCode],
                    'cost_center_id' => $employee->id_unit_kerja,
                    'start_date' => self::EFFECTIVE_FROM,
                    'end_date' => null,
                    'status' => 'active',
                    'payment_method' => 'bank_transfer',
                    'metadata' => json_encode(['seed' => 'hr-payroll-mvp'], JSON_THROW_ON_ERROR),
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                    'approved_by' => $actorId,
                    'approved_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ],
            );

            $contractId = DB::table('hr_payroll_employment_contracts')->where('contract_no', $contractNo)->value('id');
            $this->seedEmployeeComponent($contractId, $components['GAPOK'], null, null, 1, $actorId, $now);
            $this->seedEmployeeComponent($contractId, $components['T_TRANSPORT'], 500000, null, 1, $actorId, $now);

            if ($isLecturer && ! $isExternal) {
                $this->seedEmployeeComponent($contractId, $components['T_JAB_FUN'], 750000 + (($index % 3) * 250000), null, 1, $actorId, $now);
            }

            $dummyAccount = '9900'.str_pad((string) $employee->id, 8, '0', STR_PAD_LEFT);
            $fingerprint = hash_hmac('sha256', $dummyAccount, (string) config('app.key'));
            $hasPrimaryAccount = DB::table('hr_payroll_bank_accounts')
                ->where('dosen_staff_id', $employee->id)
                ->where('is_primary', true)
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->exists();

            if (! $hasPrimaryAccount) {
                DB::table('hr_payroll_bank_accounts')->updateOrInsert(
                    ['dosen_staff_id' => $employee->id, 'account_no_fingerprint' => $fingerprint],
                    [
                        'bank_code' => 'MVP-BANK',
                        'bank_name' => 'Bank Demo MVP',
                        'account_no_encrypted' => Crypt::encryptString($dummyAccount),
                        'account_no_last4' => substr($dummyAccount, -4),
                        'account_name' => 'PEGAWAI MVP '.$employee->id,
                        'is_primary' => true,
                        'is_active' => true,
                        'verified_by' => $actorId,
                        'verified_at' => $now,
                        'created_by' => $actorId,
                        'updated_by' => $actorId,
                        'created_at' => $now,
                        'updated_at' => $now,
                        'deleted_at' => null,
                    ],
                );
            }

            DB::table('hr_payroll_statutory_profiles')->updateOrInsert(
                ['dosen_staff_id' => $employee->id, 'effective_from' => self::EFFECTIVE_FROM],
                [
                    'tax_subject_type' => $isExternal ? 'non_employee' : 'employee',
                    'tax_status' => 'TK/0',
                    'npwp_nik_encrypted' => null,
                    'npwp_nik_fingerprint' => null,
                    'bpjs_health_no_encrypted' => null,
                    'bpjs_health_fingerprint' => null,
                    'bpjs_labor_no_encrypted' => null,
                    'bpjs_labor_fingerprint' => null,
                    'effective_to' => null,
                    'metadata' => json_encode(['demo_only' => true], JSON_THROW_ON_ERROR),
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ],
            );
        }
    }

    private function ensureMinimumStaffPopulation(CarbonImmutable $now): void
    {
        $existingStaffCount = DB::table('dosen_staff')
            ->whereNull('deleted_at')
            ->where('is_dosen', false)
            ->count();
        $missing = max(0, 20 - $existingStaffCount);

        if ($missing === 0) {
            return;
        }

        $unitId = Schema::hasTable('m_unit_kerja')
            ? DB::table('m_unit_kerja')->whereNull('deleted_at')->orderByDesc('is_active')->orderBy('id')->value('id')
            : null;

        $inserted = 0;
        $seedNumber = 1;

        while ($inserted < $missing && $seedNumber <= 999) {
            $nip = 'MVP-STAFF-'.str_pad((string) $seedNumber, 3, '0', STR_PAD_LEFT);

            if (DB::table('dosen_staff')->where('nip', $nip)->whereNull('deleted_at')->exists()) {
                $seedNumber++;
                continue;
            }

            $fullName = 'Karyawan Demo MVP '.str_pad((string) $seedNumber, 2, '0', STR_PAD_LEFT);
            $biodataId = DB::table('hr_biodata')
                ->where('nama_lengkap', $fullName)
                ->whereNull('deleted_at')
                ->value('id');

            if ($biodataId === null) {
                $biodataId = DB::table('hr_biodata')->insertGetId([
                    'nama_lengkap' => $fullName,
                    'nama_panggilan' => 'Staff '.$seedNumber,
                    'tempat_lahir' => 'Kota Demo',
                    'tgl_lahir' => CarbonImmutable::create(1990, 1, 1)->addDays($seedNumber * 37)->toDateString(),
                    'gender' => $seedNumber % 2 === 0 ? 'P' : 'L',
                    'is_wni' => true,
                    'alamat_rumah' => 'Alamat dummy untuk demonstrasi MVP',
                    'info' => json_encode([
                        'seed' => 'hr-payroll-mvp',
                        'seed_key' => $nip,
                        'dummy' => true,
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ]);
            }

            DB::table('dosen_staff')->insert([
                'nip' => $nip,
                'nidn' => null,
                'id_status_dosen_staf' => null,
                'id_ikatan_kerja' => null,
                'id_pangkat_golongan' => null,
                'id_jabatan_fungsional' => null,
                'id_jabatan_struktural' => null,
                'id_hr_biodata' => $biodataId,
                'is_dosen' => false,
                'id_unit_kerja' => $unitId,
                'keterangan' => 'Data dummy MVP HR Payroll',
                'gelar_depan' => null,
                'gelar_belakang' => null,
                'tgl_masuk' => self::EFFECTIVE_FROM,
                'id_feeder' => null,
                'is_external' => false,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]);

            $inserted++;
            $seedNumber++;
        }

        if ($inserted < $missing) {
            throw new RuntimeException('Gagal melengkapi 20 karyawan dummy MVP karena rentang NIP dummy habis.');
        }
    }

    private function seedEmployeeComponent(
        int $contractId,
        int $componentId,
        ?float $amount,
        ?float $rate,
        ?float $quantity,
        ?int $actorId,
        CarbonImmutable $now,
    ): void {
        DB::table('hr_payroll_employee_components')->updateOrInsert(
            [
                'contract_id' => $contractId,
                'component_id' => $componentId,
                'effective_from' => self::EFFECTIVE_FROM,
            ],
            [
                'amount' => $amount,
                'rate' => $rate,
                'quantity' => $quantity,
                'priority' => 100,
                'effective_to' => null,
                'source_document_id' => null,
                'status' => 'active',
                'notes' => 'Seed demonstrasi MVP',
                'created_by' => $actorId,
                'updated_by' => $actorId,
                'approved_by' => $actorId,
                'approved_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
        );
    }

    private function seedTeachingProjection(?int $actorId, CarbonImmutable $now): void
    {
        if (! Schema::hasTable('jadwal_kelas_dosen') || ! Schema::hasTable('jadwal_kelas_matkul')) {
            return;
        }

        // This seeder owns the teaching projection for its demo contracts. Rebuild
        // that bounded projection on every run so rows that fall out of the latest
        // 200-record source window do not linger and inflate honorarium totals.
        $mvpLecturerIds = DB::table('hr_payroll_employment_contracts as c')
            ->join('dosen_staff as ds', 'ds.id', '=', 'c.dosen_staff_id')
            ->where('c.status', 'active')
            ->whereNull('c.deleted_at')
            ->where('ds.is_dosen', true)
            ->whereRaw("c.metadata->>'seed' = ?", ['hr-payroll-mvp'])
            ->pluck('c.dosen_staff_id');

        if ($mvpLecturerIds->isNotEmpty()) {
            DB::table('hr_payroll_teaching_assignments')
                ->whereIn('lecturer_id', $mvpLecturerIds->all())
                ->delete();
        }

        $rows = DB::table('jadwal_kelas_dosen as jkd')
            ->join('jadwal_kelas_matkul as jkm', 'jkm.id', '=', 'jkd.id_jadwal_kelas_matkul')
            ->join('hr_payroll_employment_contracts as c', 'c.dosen_staff_id', '=', 'jkd.id_dosen')
            ->whereNull('jkd.deleted_at')
            ->whereNull('jkm.deleted_at')
            ->whereNull('c.deleted_at')
            ->where('c.status', 'active')
            ->whereNotNull('jkm.id_tahun_akademik')
            ->select([
                'jkm.id_tahun_akademik',
                'jkm.id as class_schedule_id',
                'jkd.id_dosen as lecturer_id',
                'jkd.is_primary',
                'jkm.sks',
                'jkm.jml_pertemuan',
            ])
            ->orderByDesc('jkm.id_tahun_akademik')
            ->orderByDesc('jkm.id')
            ->orderBy('jkd.id')
            ->limit(200)
            ->get();

        $teacherCounts = $rows->groupBy('class_schedule_id')->map->count();

        foreach ($rows as $row) {
            $teacherCount = max(1, (int) ($teacherCounts[$row->class_schedule_id] ?? 1));
            $share = round(1 / $teacherCount, 6);
            $source = implode('|', [$row->id_tahun_akademik, $row->class_schedule_id, $row->lecturer_id, $row->sks, $share]);

            DB::table('hr_payroll_teaching_assignments')->updateOrInsert(
                [
                    'academic_year_id' => $row->id_tahun_akademik,
                    'class_schedule_id' => $row->class_schedule_id,
                    'lecturer_id' => $row->lecturer_id,
                ],
                [
                    'credits' => max(0, (float) ($row->sks ?? 0)),
                    'lecturer_share' => $share,
                    'class_factor' => 1,
                    'capacity_factor' => 1,
                    'target_meetings' => max(1, (int) ($row->jml_pertemuan ?? 14)),
                    'assignment_role' => $row->is_primary ? 'primary' : 'team',
                    'source_updated_at' => $now,
                    'source_hash' => hash('sha256', $source),
                    'status' => 'verified',
                    'verified_by' => $actorId,
                    'verified_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }

        $assignments = DB::table('hr_payroll_teaching_assignments')
            ->where('status', 'verified')
            ->orderBy('id')
            ->limit(200)
            ->get(['id', 'target_meetings']);

        foreach ($assignments as $assignment) {
            $realized = min(4, max(1, (int) $assignment->target_meetings));
            for ($meeting = 1; $meeting <= $realized; $meeting++) {
                $sourceId = sprintf('MVP-%d-%02d', $assignment->id, $meeting);
                DB::table('hr_payroll_teaching_realizations')->updateOrInsert(
                    ['assignment_id' => $assignment->id, 'meeting_source_id' => $sourceId],
                    [
                        'meeting_date' => $now->startOfMonth()->addDays(($meeting - 1) * 7)->toDateString(),
                        'verified' => true,
                        'unit' => 1,
                        'meeting_type' => 'lecture',
                        'source_updated_at' => $now,
                        'source_hash' => hash('sha256', $sourceId),
                        'verified_by' => $actorId,
                        'verified_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                );
            }
        }
    }

    private function seedVariableInputs(?int $actorId, CarbonImmutable $now): void
    {
        $overtimeComponentId = DB::table('hr_payroll_components')->where('code', 'LEMBUR')->value('id');
        if ($overtimeComponentId === null) {
            return;
        }

        $staff = DB::table('hr_payroll_employment_contracts as c')
            ->join('hr_payroll_pay_groups as pg', 'pg.id', '=', 'c.pay_group_id')
            ->where('pg.code', 'STAFF')
            ->where('c.status', 'active')
            ->whereNull('c.deleted_at')
            ->orderBy('c.dosen_staff_id')
            ->limit(20)
            ->pluck('c.dosen_staff_id');

        foreach ($staff as $index => $employeeId) {
            $hours = 2 + (($index % 4) * 2);
            $sourceId = sprintf('MVP-LEMBUR-%s-%d', $now->format('Ym'), $employeeId);
            DB::table('hr_payroll_variable_inputs')->updateOrInsert(
                [
                    'component_id' => $overtimeComponentId,
                    'source_type' => 'mvp_overtime',
                    'source_id' => $sourceId,
                ],
                [
                    'employee_id' => $employeeId,
                    'quantity' => $hours,
                    'rate' => 40000,
                    'amount' => $hours * 40000,
                    'service_period_start' => $now->startOfMonth()->toDateString(),
                    'service_period_end' => $now->endOfMonth()->toDateString(),
                    'status' => 'approved',
                    'reason_code' => 'MVP_DEMO',
                    'notes' => 'Data lembur demonstrasi MVP',
                    'attachment_id' => null,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                    'approved_by' => $actorId,
                    'approved_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ],
            );
        }
    }

    private function seedDemoRuns(?int $actorId, CarbonImmutable $now): void
    {
        // Adjustments created by this seeder reference calculated run lines.
        // Remove only the bounded MVP-owned rows before those lines are rebuilt;
        // seedDemoDisbursement recreates them after calculation completes.
        DB::table('hr_payroll_adjustments')
            ->where('reason_code', 'manual_correction')
            ->where('notes', 'like', 'Penyesuaian demonstrasi MVP MVP-%')
            ->delete();

        $groups = DB::table('hr_payroll_pay_groups')
            ->whereIn('code', ['DOSEN-TETAP', 'DOSEN-LB', 'STAFF'])
            ->pluck('id', 'code');
        $components = DB::table('hr_payroll_components')->pluck('id', 'code');
        $componentRows = DB::table('hr_payroll_components')->get()->keyBy('id');

        foreach ($groups as $groupCode => $groupId) {
            $periodCode = 'MVP-'.$now->format('Y-m').'-'.$groupCode;
            DB::table('hr_payroll_periods')->updateOrInsert(
                ['pay_group_id' => $groupId, 'period_code' => $periodCode],
                [
                    'year' => (int) $now->year,
                    'month' => (int) $now->month,
                    'start_date' => $now->startOfMonth()->toDateString(),
                    'end_date' => $now->endOfMonth()->toDateString(),
                    'cutoff_at' => $now->startOfMonth()->addDays(22)->endOfDay(),
                    'payment_date' => $now->startOfMonth()->addDays(26)->toDateString(),
                    'status' => 'processing',
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                    'closed_by' => null,
                    'closed_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            $periodId = DB::table('hr_payroll_periods')
                ->where('pay_group_id', $groupId)
                ->where('period_code', $periodCode)
                ->value('id');
            $idempotencyKey = 'mvp-run-'.$periodCode.'-r1';

            DB::table('hr_payroll_runs')->updateOrInsert(
                ['idempotency_key' => $idempotencyKey],
                [
                    'period_id' => $periodId,
                    'run_type' => 'regular',
                    'revision' => 1,
                    'status' => 'needs_review',
                    'policy_bundle_hash' => hash('sha256', 'MVP-POLICY-BUNDLE-1'),
                    'source_bundle_hash' => hash('sha256', 'MVP-SOURCE-'.$periodCode),
                    'calculated_by' => $actorId,
                    'calculated_at' => $now,
                    'verified_by' => null,
                    'verified_at' => null,
                    'approved_by' => null,
                    'approved_at' => null,
                    'finalized_by' => null,
                    'finalized_at' => null,
                    'locked_at' => null,
                    'notes' => 'Payroll run demonstrasi MVP',
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            $runId = DB::table('hr_payroll_runs')->where('idempotency_key', $idempotencyKey)->value('id');
            $snapshotPayload = ['seed' => 'hr-payroll-mvp', 'period' => $periodCode, 'generated_at' => $now->toIso8601String()];
            DB::table('hr_payroll_source_snapshots')->updateOrInsert(
                ['run_id' => $runId, 'source_domain' => 'manual'],
                [
                    'source_cutoff_at' => $now,
                    'snapshot_key' => 'mvp-snapshot-'.$periodCode,
                    'payload_hash' => hash('sha256', json_encode($snapshotPayload, JSON_THROW_ON_ERROR)),
                    'record_count' => 1,
                    'payload_json' => json_encode($snapshotPayload, JSON_THROW_ON_ERROR),
                    'created_by' => $actorId,
                    'created_at' => $now,
                ],
            );

            $contracts = DB::table('hr_payroll_employment_contracts')
                ->where('pay_group_id', $groupId)
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->limit(70)
                ->get();

            foreach ($contracts as $contract) {
                $lines = $this->buildDemoLines($contract, $components, $componentRows, $now);
                $gross = collect($lines)->whereIn('kind', ['earning', 'reimbursement'])->sum('amount');
                $deductions = collect($lines)->where('kind', 'deduction')->sum('amount');
                $net = $gross - $deductions;
                $exceptionCount = $net < 0 ? 1 : 0;
                $contractSnapshot = [
                    'contract_no' => $contract->contract_no,
                    'employment_category' => $contract->employment_category,
                    'grade_id' => $contract->grade_id,
                    'cost_center_id' => $contract->cost_center_id,
                ];

                DB::table('hr_payroll_run_employees')->updateOrInsert(
                    ['run_id' => $runId, 'employee_id' => $contract->dosen_staff_id],
                    [
                        'contract_id' => $contract->id,
                        'contract_snapshot_json' => json_encode($contractSnapshot, JSON_THROW_ON_ERROR),
                        'gross' => $gross,
                        'deductions' => $deductions,
                        'net' => $net,
                        'employer_cost' => $gross,
                        'status' => $exceptionCount > 0 ? 'blocked' : 'warning',
                        'exception_count' => $exceptionCount,
                        'calculation_hash' => hash('sha256', json_encode($lines, JSON_THROW_ON_ERROR)),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                );

                $runEmployeeId = DB::table('hr_payroll_run_employees')
                    ->where('run_id', $runId)
                    ->where('employee_id', $contract->dosen_staff_id)
                    ->value('id');

                // Rebuild the calculated detail as one immutable-looking snapshot.
                // The demo runs remain in needs_review, so the database guard permits
                // this and stale source-derived lines cannot survive a rerun.
                DB::table('hr_payroll_run_lines')
                    ->where('run_employee_id', $runEmployeeId)
                    ->delete();

                foreach ($lines as $line) {
                    DB::table('hr_payroll_run_lines')->updateOrInsert(
                        [
                            'run_employee_id' => $runEmployeeId,
                            'component_id' => $line['component_id'],
                            'source_type' => $line['source_type'],
                            'source_id' => $line['source_id'],
                        ],
                        [
                            'component_code' => $line['code'],
                            'component_name' => $line['name'],
                            'component_kind' => $line['kind'],
                            'component_version' => 'MVP-1',
                            'sequence' => $line['sequence'],
                            'quantity' => $line['quantity'],
                            'rate' => $line['rate'],
                            'amount' => $line['amount'],
                            'employer_amount' => 0,
                            'calculation_trace_json' => json_encode($line['trace'], JSON_THROW_ON_ERROR),
                            'created_at' => $now,
                        ],
                    );
                }
            }

            DB::table('hr_payroll_approvals')->updateOrInsert(
                ['run_id' => $runId, 'stage' => 'payroll_verification', 'scope_type' => 'global', 'scope_id' => null, 'sequence' => 1],
                [
                    'decision' => 'pending',
                    'actor_id' => null,
                    'notes' => 'Menunggu verifikasi payroll MVP',
                    'decided_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }
    }

    private function seedDemoDisbursement(?int $actorId, CarbonImmutable $now): void
    {
        $runs = DB::table('hr_payroll_runs as r')
            ->join('hr_payroll_periods as p', 'p.id', '=', 'r.period_id')
            ->join('hr_payroll_pay_groups as pg', 'pg.id', '=', 'p.pay_group_id')
            ->where('r.idempotency_key', 'like', 'mvp-run-%')
            ->select(['r.id', 'p.period_code', 'pg.code as group_code'])
            ->get();

        foreach ($runs as $run) {
            $employees = DB::table('hr_payroll_run_employees as re')
                ->join('hr_payroll_bank_accounts as ba', function ($join): void {
                    $join->on('ba.dosen_staff_id', '=', 're.employee_id')
                        ->where('ba.is_primary', true)
                        ->where('ba.is_active', true)
                        ->whereNull('ba.deleted_at');
                })
                ->where('re.run_id', $run->id)
                ->select(['re.id', 're.employee_id', 're.net', 'ba.id as bank_account_id'])
                ->orderBy('re.id')
                ->get();

            if ($employees->isEmpty()) {
                continue;
            }

            $gross = (float) DB::table('hr_payroll_run_employees')->where('run_id', $run->id)->sum('gross');
            $deductions = (float) DB::table('hr_payroll_run_employees')->where('run_id', $run->id)->sum('deductions');
            $net = (float) $employees->sum('net');
            $token = $run->period_code;

            DB::table('hr_payroll_journal_batches')->updateOrInsert(
                ['idempotency_key' => 'mvp-journal-'.$token],
                [
                    'run_id' => $run->id,
                    'batch_no' => 'MVP-JRN-'.$token,
                    'status' => 'ready',
                    'total_debit' => $gross,
                    'total_credit' => $gross,
                    'external_reference' => null,
                    'created_by' => $actorId,
                    'posted_by' => null,
                    'posted_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            $journalBatchId = DB::table('hr_payroll_journal_batches')
                ->where('idempotency_key', 'mvp-journal-'.$token)
                ->value('id');
            $journalLines = [
                [1, '5100-MVP', $gross, 0, 'Beban payroll MVP'],
                [2, '2101-MVP', 0, $net, 'Utang gaji bersih MVP'],
                [3, '2201-MVP', 0, $deductions, 'Utang potongan payroll MVP'],
            ];
            foreach ($journalLines as [$lineNo, $account, $debit, $credit, $description]) {
                DB::table('hr_payroll_journal_lines')->updateOrInsert(
                    ['batch_id' => $journalBatchId, 'line_no' => $lineNo],
                    [
                        'account_code' => $account,
                        'cost_center_id' => null,
                        'debit' => $debit,
                        'credit' => $credit,
                        'component_id' => null,
                        'description' => $description,
                        'metadata' => json_encode(['seed' => 'hr-payroll-mvp'], JSON_THROW_ON_ERROR),
                        'created_at' => $now,
                    ],
                );
            }

            DB::table('hr_payroll_payment_batches')->updateOrInsert(
                ['idempotency_key' => 'mvp-payment-'.$token],
                [
                    'run_id' => $run->id,
                    'bank_code' => 'MVP-BANK',
                    'source_account_ref' => 'MVP-OPERASIONAL',
                    'batch_no' => 'MVP-PAY-'.$token,
                    'amount' => $net,
                    'recipient_count' => $employees->count(),
                    'status' => 'ready',
                    'external_reference' => null,
                    'requested_by' => $actorId,
                    'requested_at' => $now,
                    'completed_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            $paymentBatchId = DB::table('hr_payroll_payment_batches')
                ->where('idempotency_key', 'mvp-payment-'.$token)
                ->value('id');

            foreach ($employees as $employee) {
                DB::table('hr_payroll_payments')->updateOrInsert(
                    ['batch_id' => $paymentBatchId, 'run_employee_id' => $employee->id],
                    [
                        'bank_account_id' => $employee->bank_account_id,
                        'amount' => $employee->net,
                        'status' => 'pending',
                        'paid_at' => null,
                        'bank_reference' => null,
                        'failure_reason' => null,
                        'response_payload' => json_encode(['seed' => 'hr-payroll-mvp', 'simulation' => true], JSON_THROW_ON_ERROR),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                );

                $checksum = hash('sha256', implode('|', ['hr-payroll-mvp', $run->id, $employee->id, $employee->net]));
                DB::table('hr_payroll_payslips')->updateOrInsert(
                    ['run_employee_id' => $employee->id],
                    [
                        'document_id' => null,
                        'checksum' => $checksum,
                        'published_by' => $actorId,
                        'published_at' => $now,
                        'viewed_at' => null,
                        'revoked_at' => null,
                        'revoke_reason' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                );
            }

            $adjustmentEmployee = $employees->first();
            $originLineId = DB::table('hr_payroll_run_lines')
                ->where('run_employee_id', $adjustmentEmployee->id)
                ->orderBy('id')
                ->value('id');
            $componentId = DB::table('hr_payroll_components')->where('code', 'RAPEL')->value('id');
            if ($originLineId !== null && $componentId !== null) {
                $existingAdjustment = DB::table('hr_payroll_adjustments')
                    ->where('employee_id', $adjustmentEmployee->employee_id)
                    ->where('target_run_id', $run->id)
                    ->where('reason_code', 'manual_correction')
                    ->where('notes', 'Penyesuaian demonstrasi MVP '.$token)
                    ->exists();
                if (! $existingAdjustment) {
                    DB::table('hr_payroll_adjustments')->insert([
                        'employee_id' => $adjustmentEmployee->employee_id,
                        'origin_run_line_id' => $originLineId,
                        'target_run_id' => $run->id,
                        'component_id' => $componentId,
                        'amount' => 100000,
                        'reason_code' => 'manual_correction',
                        'notes' => 'Penyesuaian demonstrasi MVP '.$token,
                        'attachment_id' => null,
                        'status' => 'approved',
                        'created_by' => $actorId,
                        'approved_by' => $actorId,
                        'approved_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function buildDemoLines(object $contract, $componentIds, $componentRows, CarbonImmutable $now): array
    {
        $lines = [];
        $gradeRate = DB::table('hr_payroll_component_rates')
            ->where('component_id', $componentIds['GAPOK'])
            ->where('scope_type', 'grade')
            ->where('scope_id', $contract->grade_id)
            ->whereNull('deleted_at')
            ->value('amount') ?? 0;

        $employeeComponents = DB::table('hr_payroll_employee_components')
            ->where('contract_id', $contract->id)
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->get();

        foreach ($employeeComponents as $assignment) {
            $component = $componentRows[$assignment->component_id] ?? null;
            if ($component === null) {
                continue;
            }

            $amount = $component->code === 'GAPOK' ? (float) $gradeRate : (float) ($assignment->amount ?? 0);
            $lines[] = $this->line($component, $amount, $assignment->quantity, $assignment->rate, 'employee_component', (string) $assignment->id);
        }

        $variableInputs = DB::table('hr_payroll_variable_inputs')
            ->where('employee_id', $contract->dosen_staff_id)
            ->where('status', 'approved')
            ->whereDate('service_period_start', '<=', $now->endOfMonth())
            ->whereDate('service_period_end', '>=', $now->startOfMonth())
            ->get();

        foreach ($variableInputs as $input) {
            $component = $componentRows[$input->component_id] ?? null;
            if ($component !== null) {
                $lines[] = $this->line($component, (float) $input->amount, $input->quantity, $input->rate, 'variable_input', (string) $input->id);
            }
        }

        if (str_starts_with($contract->employment_category, 'lecturer')) {
            $teaching = DB::table('hr_payroll_teaching_assignments as ta')
                ->leftJoin('hr_payroll_teaching_realizations as tr', function ($join): void {
                    $join->on('tr.assignment_id', '=', 'ta.id')->where('tr.verified', true);
                })
                ->where('ta.lecturer_id', $contract->dosen_staff_id)
                ->where('ta.status', 'verified')
                ->groupBy('ta.lecturer_id')
                ->selectRaw('COALESCE(SUM(ta.credits * ta.lecturer_share * ta.class_factor * ta.capacity_factor), 0) AS recognized_credits')
                ->selectRaw('COUNT(tr.id) AS realized_meetings')
                ->first();

            $credits = (float) ($teaching->recognized_credits ?? 0);
            if ($credits > 0 && isset($componentIds['HON_AJAR'])) {
                $component = $componentRows[$componentIds['HON_AJAR']];
                $rate = 500000;
                $lines[] = $this->line(
                    $component,
                    round($credits * $rate, 2),
                    $credits,
                    $rate,
                    'teaching_summary',
                    'MVP-'.$now->format('Ym').'-'.$contract->dosen_staff_id,
                );
            }
        }

        $gross = collect($lines)->whereIn('kind', ['earning', 'reimbursement'])->sum('amount');
        if ($gross > 0 && isset($componentIds['PPH21'])) {
            $component = $componentRows[$componentIds['PPH21']];
            $lines[] = $this->line(
                $component,
                round($gross * 0.025, 0),
                $gross,
                0.025,
                'mvp_demo_statutory',
                'PPH21-'.$now->format('Ym').'-'.$contract->dosen_staff_id,
                ['warning' => 'Demo only; bukan kalkulasi pajak produksi'],
            );
        }

        return $lines;
    }

    /** @return array<string, mixed> */
    private function line(
        object $component,
        float $amount,
        mixed $quantity,
        mixed $rate,
        string $sourceType,
        string $sourceId,
        array $extraTrace = [],
    ): array {
        return [
            'component_id' => $component->id,
            'code' => $component->code,
            'name' => $component->name,
            'kind' => $component->kind,
            'sequence' => $component->sequence,
            'quantity' => $quantity,
            'rate' => $rate,
            'amount' => round($amount, 2),
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'trace' => [
                'seed' => 'hr-payroll-mvp',
                'formula' => $quantity !== null && $rate !== null ? 'quantity × rate' : 'fixed amount',
                ...$extraTrace,
            ],
        ];
    }
}
