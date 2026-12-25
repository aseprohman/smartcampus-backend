<?php

namespace App\Core\Shared\Support\Codec;

use App\Core\Application\Exceptions\NotFoundException;

final class SimpleCrypto
{
    private const TOKENKEY = 'sm4rtc4mpusK3R3N';

    public static function encrypt(
        string $plainText
        //string $key
    ): string {
        $cipher = 'AES-256-CBC';

        $iv = random_bytes(16);

        $encrypted = openssl_encrypt(
            $plainText,
            $cipher,
            hash('sha256', self::TOKENKEY, true),
            OPENSSL_RAW_DATA,
            $iv
        );

        return self::base64UrlEncode(
             $iv . $encrypted
        );
    }

    public static function decrypt(
        string $encryptedText        
    ): string {
        $cipher = 'AES-256-CBC';

        $payload = self::base64UrlDecode($encryptedText);

        if (strlen($payload) <= 16) {
            throw new NotFoundException('File preview not found.');
        }

        $iv = substr($payload, 0, 16);

        $encrypted = substr(
            $payload,
            16
        );

        $decrypted = openssl_decrypt(
            $encrypted,
            $cipher,
            hash('sha256', self::TOKENKEY, true),
            OPENSSL_RAW_DATA,
            $iv
        );

        if (! is_string($decrypted) || $decrypted === '') {
            throw new NotFoundException('File preview not found.');
        }

        return $decrypted;
    }

    public static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $value): string
    {
        $normalized = strtr($value, '-_', '+/');
        $padding = strlen($normalized) % 4;

        if ($padding > 0) {
            $normalized .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($normalized, true);

        if (! is_string($decoded)) {
            throw new NotFoundException('File preview not found.');
        }

        return $decoded;
    }    
    
}