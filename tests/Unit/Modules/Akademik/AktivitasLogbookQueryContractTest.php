<?php

namespace Tests\Unit\Modules\Akademik;

use App\Modules\Akademik\Application\DTO\Aktivitas\IndexMahasiswaAktivitasLogbookData;
use App\Modules\Akademik\Application\Queries\Aktivitas\GetMahasiswaAktivitasLogbookListQuery;
use App\Modules\Akademik\Domain\Contracts\Aktivitas\MahasiswaAktivitasLogbookRepositoryInterface;
use App\Modules\Akademik\Domain\Policies\Aktivitas\MahasiswaAktivitasLogbookDokumentasiPolicy;
use App\Modules\Akademik\Domain\Policies\Aktivitas\MahasiswaAktivitasLogbookPolicy;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitas;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbook;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbookDokumentasi;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasPersonel;
use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator as LengthAwarePaginatorContract;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

final class AktivitasLogbookQueryContractTest extends TestCase
{
    public function test_activity_filter_reaches_repository_for_the_top_level_logbook_endpoint(): void
    {
        $repository = new class implements MahasiswaAktivitasLogbookRepositoryInterface
        {
            /** @var array<string, mixed> */
            public array $criteria = [];

            public function paginate(
                array $criteria = [],
                int $perPage = 15,
                ?int $page = null,
            ): LengthAwarePaginatorContract {
                $this->criteria = $criteria;

                return new LengthAwarePaginator([], 0, $perPage, $page ?? 1);
            }
        };

        $query = new GetMahasiswaAktivitasLogbookListQuery($repository);
        $query->execute(new IndexMahasiswaAktivitasLogbookData(
            filters: [
                'id_mahasiswa_aktivitas' => 41,
                'unknown_filter' => 'discarded',
            ],
            page: 1,
            perPage: 6,
            sortBy: 'tanggal',
            sortDirection: 'desc',
        ));

        self::assertSame(41, $repository->criteria['filters']['id_mahasiswa_aktivitas']);
        self::assertArrayNotHasKey('unknown_filter', $repository->criteria['filters']);
        self::assertSame(['tanggal' => 'desc'], $repository->criteria['sort']);
    }

    public function test_feeder_synced_activity_blocks_logbook_and_document_deletion(): void
    {
        $actor = new GenericUser(['id' => 7, 'status' => 'active']);
        $activity = (new MahasiswaAktivitas)->forceFill(['id' => 41, 'id_feeder' => 'feeder-41']);
        $personnel = (new MahasiswaAktivitasPersonel)->forceFill(['id' => 51]);
        $personnel->setRelation('mahasiswaAktivitas', $activity);
        $logbook = (new MahasiswaAktivitasLogbook)->forceFill(['id' => 61]);
        $logbook->setRelation('mahasiswaAktivitasPersonel', $personnel);
        $document = (new MahasiswaAktivitasLogbookDokumentasi)->forceFill(['id' => 71]);
        $document->setRelation('mahasiswaAktivitasLogbook', $logbook);

        self::assertFalse((new MahasiswaAktivitasLogbookPolicy)->delete($actor, $logbook));
        self::assertFalse(
            (new MahasiswaAktivitasLogbookDokumentasiPolicy)->delete($actor, $document),
        );
    }
}
