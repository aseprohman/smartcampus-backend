<?php

namespace App\Modules\IAM\Application\Commands;

use App\Modules\IAM\Infrastructure\Database\Seeders\IAMMissingStudentUsersSeeder;
use Illuminate\Console\Command;
use RuntimeException;

final class CreateMissingStudentUsersCommand extends Command
{
    protected $signature = 'iam:students:create-missing-users
        {id_prodi : ID program studi mahasiswa}
        {tahun_angkatan : Tahun awal periode masuk, contoh: 2025}';

    protected $description = 'Create missing student IAM identities for one study program and cohort year.';

    public function handle(IAMMissingStudentUsersSeeder $seeder): int
    {
        $studyProgramId = filter_var($this->argument('id_prodi'), FILTER_VALIDATE_INT);
        $cohortYear = filter_var($this->argument('tahun_angkatan'), FILTER_VALIDATE_INT);

        if ($studyProgramId === false || $studyProgramId < 1) {
            $this->error('id_prodi must be a positive integer.');

            return self::INVALID;
        }

        if ($cohortYear === false || $cohortYear < 1900 || $cohortYear > 9999) {
            $this->error('tahun_angkatan must be a four-digit year.');

            return self::INVALID;
        }

        $seeder->setContainer($this->laravel);
        $seeder->setCommand($this);

        try {
            $seeder->run($studyProgramId, $cohortYear);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
