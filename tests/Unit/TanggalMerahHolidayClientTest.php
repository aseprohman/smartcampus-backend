<?php

namespace Tests\Unit;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Infrastructure\Integrations\TanggalMerah\TanggalMerahHolidayClient;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class TanggalMerahHolidayClientTest extends TestCase
{
    public function test_it_maps_holidays_and_collective_leave_for_a_year(): void
    {
        Http::fake([
            'https://tanggalmerah.upset.dev/api/holidays*' => Http::response([
                'success' => true,
                'data' => [
                    ['date' => '2026-01-01', 'day' => 'Kamis', 'name' => 'Tahun Baru', 'type' => 'holiday'],
                    ['date' => '2026-03-20', 'day' => 'Jumat', 'name' => 'Cuti Bersama', 'type' => 'leave'],
                ],
                'meta' => ['year' => 2026, 'count' => 2],
            ]),
        ]);

        $holidays = (new TanggalMerahHolidayClient(app(Factory::class)))->forYear(2026);

        self::assertCount(2, $holidays);
        self::assertSame('2026-01-01', $holidays[0]->date);
        self::assertSame('Tahun Baru', $holidays[0]->name);
        self::assertSame('leave', $holidays[1]->type);

        Http::assertSent(static fn ($request): bool => $request->url() === 'https://tanggalmerah.upset.dev/api/holidays?year=2026');
    }

    public function test_it_maps_provider_failures_to_a_safe_gateway_error(): void
    {
        Http::fake([
            'https://tanggalmerah.upset.dev/api/holidays*' => Http::response([
                'success' => false,
                'error' => 'No data for year.',
            ], 404),
        ]);

        try {
            (new TanggalMerahHolidayClient(app(Factory::class)))->forYear(2099);
            self::fail('Expected holiday API exception was not thrown.');
        } catch (ApiException $exception) {
            self::assertSame(502, $exception->statusCode());
            self::assertSame('HOLIDAY_API_UNAVAILABLE', $exception->errorCode());
        }
    }
}
