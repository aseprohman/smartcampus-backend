<?php

namespace Tests\Unit;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\Keuangan\Application\Actions\Beasiswa\CreateBeasiswaPenerimaAction;
use App\Modules\Keuangan\Application\DTO\Beasiswa\CreateBeasiswaPenerimaData;
use App\Modules\Keuangan\Application\Services\Beasiswa\BeasiswaPenerimaMutationService;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakeTransactionManager;
use Tests\TestCase;

final class CreateBeasiswaPenerimaActionTest extends TestCase
{
    public function test_it_throws_core_api_exception_when_save_fails(): void
    {
        $databasePath = database_path('testing-create-beasiswa-penerima-action.sqlite');

        if (file_exists($databasePath)) {
            unlink($databasePath);
        }

        touch($databasePath);

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', $databasePath);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $transactions = new FakeTransactionManager;
        $service = new BeasiswaPenerimaMutationService;

        $action = new CreateBeasiswaPenerimaAction($transactions, $service);

        try {
            $action->execute(new CreateBeasiswaPenerimaData([
                'id_beasiswa' => 1,
                'id_mahasiswa_account' => 10,
                'id_tahun_akademik' => 5,
                'jml_beasiswa' => 100000,
            ]));
        } catch (ApiException $exception) {
            self::assertSame(500, $exception->statusCode());
            self::assertSame(ErrorCode::INTERNAL_SERVER_ERROR->value, $exception->errorCode());
            self::assertSame('Failed to save BeasiswaPenerima.', $exception->getMessage());
            return;
        }

        self::fail('Expected ApiException was not thrown.');
    }
}
