<?php

namespace App\Core\Infrastructure\Integrations\TanggalMerah;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Application\Support\Holidays\IndonesianHoliday;
use App\Core\Application\Support\Holidays\IndonesianHolidayProviderInterface;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory as HttpFactory;
use Throwable;
use UnexpectedValueException;

final readonly class TanggalMerahHolidayClient implements IndonesianHolidayProviderInterface
{
    public function __construct(private HttpFactory $http) {}

    public function forYear(int $year): array
    {
        try {
            $response = $this->http
                ->baseUrl(rtrim((string) config('services.tanggal_merah.base_url'), '/'))
                ->acceptJson()
                ->timeout((int) config('services.tanggal_merah.timeout', 10))
                ->retry(2, 200)
                ->get('/api/holidays', ['year' => $year])
                ->throw();

            $payload = $response->json();

            if (! is_array($payload) || ($payload['success'] ?? false) !== true || ! is_array($payload['data'] ?? null)) {
                throw new UnexpectedValueException('Invalid response envelope.');
            }

            return array_map(
                fn (mixed $item): IndonesianHoliday => $this->mapHoliday($item, $year),
                array_values($payload['data']),
            );
        } catch (Throwable $exception) {
            throw new ApiException(
                message: 'Gagal mengambil data hari libur Indonesia.',
                statusCode: 502,
                errorCode: 'HOLIDAY_API_UNAVAILABLE',
                previous: $exception,
            );
        }
    }

    private function mapHoliday(mixed $item, int $year): IndonesianHoliday
    {
        if (! is_array($item)) {
            throw new UnexpectedValueException('Invalid holiday entry.');
        }

        $date = trim((string) ($item['date'] ?? ''));
        $name = trim((string) ($item['name'] ?? ''));
        $type = trim((string) ($item['type'] ?? ''));

        $parsedDate = CarbonImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $date || $parsedDate->year !== $year) {
            throw new UnexpectedValueException('Invalid holiday date.');
        }

        if ($name === '' || ! in_array($type, ['holiday', 'leave'], true)) {
            throw new UnexpectedValueException('Invalid holiday name or type.');
        }

        return new IndonesianHoliday($date, $name, $type);
    }
}
