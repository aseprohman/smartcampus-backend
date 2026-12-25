<?php

namespace App\Core\Application\Support\XlsImporter;

use JsonException;
use RuntimeException;

final class XlsImportMappingParser
{
    /**
     * @return array<string, mixed>
     */
    public function parse(string $mapping): array
    {
        $trimmed = trim($mapping);

        if ($trimmed === '') {
            throw new RuntimeException('Argument arraymapping wajib diisi dalam format JSON.');
        }

        try {
            $decoded = json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Argument arraymapping bukan JSON yang valid: '.$exception->getMessage(), 0, $exception);
        }

        if (! is_array($decoded)) {
            throw new RuntimeException('Argument arraymapping harus decode menjadi object/array JSON.');
        }

        return $decoded;
    }
}
