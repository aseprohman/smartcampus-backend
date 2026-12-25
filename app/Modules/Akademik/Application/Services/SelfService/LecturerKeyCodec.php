<?php

namespace App\Modules\Akademik\Application\Services\SelfService;

use InvalidArgumentException;

final class LecturerKeyCodec
{
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;

    public function decrypt(string $token): string
    {
        $payload = $this->decodeBase64Url($token);
        if (strlen($payload) <= self::IV_LENGTH + self::TAG_LENGTH) {
            throw new InvalidArgumentException('Lecturer key tidak valid.');
        }

        $iv = substr($payload, 0, self::IV_LENGTH);
        $tag = substr($payload, -self::TAG_LENGTH);
        $cipherText = substr($payload, self::IV_LENGTH, -self::TAG_LENGTH);
        $secret = (string) config('lecturer-portal.lecturer_key_secret');
        if ($secret === '') {
            throw new InvalidArgumentException('Lecturer key secret belum dikonfigurasi.');
        }

        $plainText = openssl_decrypt(
            $cipherText,
            'aes-256-gcm',
            hash('sha256', $secret, true),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
        );

        if (! is_string($plainText) || ! ctype_digit($plainText) || (int) $plainText < 1) {
            throw new InvalidArgumentException('Lecturer key tidak valid.');
        }

        return $plainText;
    }

    private function decodeBase64Url(string $token): string
    {
        $normalized = strtr(trim($token), '-_', '+/');
        $padded = str_pad($normalized, (int) ceil(strlen($normalized) / 4) * 4, '=', STR_PAD_RIGHT);
        $decoded = base64_decode($padded, true);
        if (! is_string($decoded)) {
            throw new InvalidArgumentException('Lecturer key tidak valid.');
        }

        return $decoded;
    }
}
