<?php

namespace App\Core\Shared\Support\Codec;

use App\Core\Application\Exceptions\NotFoundException;
use JsonException;

final class PathPreviewCodec
{
    private const PREFIX = 'sm4rtc4mpus.';

    public function encodePath(string $fullPath, ?string $encryptionToken = null): string
    {
        $path = $this->normalizePath($fullPath);

        $payload = $this->hasEncryptionToken($encryptionToken)
            ? $this->encryptPath($path, $encryptionToken)
            : ['p' => $path];

        $json = json_encode($this->canonicalize($payload), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        return self::PREFIX.$this->base64UrlEncode($json);
    }

    public function decodePath(string $token, ?string $encryptionToken = null): string
    {
        $token = trim($token);

        if (! str_starts_with($token, self::PREFIX)) {
            throw new NotFoundException('File preview not found.');
        }

        $encodedPayload = substr($token, strlen(self::PREFIX));

        if (! is_string($encodedPayload) || $encodedPayload === '') {
            throw new NotFoundException('File preview not found.');
        }

        try {
            $json = $this->base64UrlDecode($encodedPayload);
            $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new NotFoundException('File preview not found.');
        }

        if (! is_array($payload) || ! array_key_exists('p', $payload) || ! is_string($payload['p'])) {
            if (
                ! $this->hasEncryptionToken($encryptionToken)
                || ! array_key_exists('v', $payload)
                || (int) $payload['v'] !== 1
                || ! array_key_exists('i', $payload)
                || ! array_key_exists('t', $payload)
                || ! array_key_exists('c', $payload)
                || ! is_string($payload['i'])
                || ! is_string($payload['t'])
                || ! is_string($payload['c'])
            ) {
                throw new NotFoundException('File preview not found.');
            }

            return $this->decryptPath($payload, $encryptionToken);
        }

        return $this->normalizePath($payload['p']);
    }

    /**
     * @return array<mixed>
     */
    private function canonicalize(array $payload): array
    {
        $canonical = [];
        $keys = array_keys($payload);
        sort($keys, SORT_STRING);

        foreach ($keys as $key) {
            $value = $payload[$key];

            if (is_array($value)) {
                $canonical[$key] = $this->isList($value)
                    ? array_map(fn (mixed $item): mixed => is_array($item) ? $this->canonicalize($item) : $item, $value)
                    : $this->canonicalize($value);

                continue;
            }

            $canonical[$key] = $value;
        }

        return $canonical;
    }

    private function isList(array $value): bool
    {
        return array_is_list($value);
    }

    /**
     * @param array{v:int,i:string,t:string,c:string} $payload
     */
    private function decryptPath(array $payload, ?string $encryptionToken): string
    {
        $key = $this->deriveEncryptionKey($encryptionToken);
        $iv = $this->base64UrlDecode($payload['i']);
        $tag = $this->base64UrlDecode($payload['t']);
        $ciphertext = $this->base64UrlDecode($payload['c']);

        if (strlen($iv) !== 12 || strlen($tag) === 0 || $ciphertext === '') {
            throw new NotFoundException('File preview not found.');
        }

        $plaintext = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if (! is_string($plaintext) || $plaintext === '') {
            throw new NotFoundException('File preview not found.');
        }

        return $this->normalizePath($plaintext);
    }

    /**
     * @return array{v:int,i:string,t:string,c:string}
     */
    private function encryptPath(string $path, ?string $encryptionToken): array
    {
        $key = $this->deriveEncryptionKey($encryptionToken);
        $iv = random_bytes(12);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $path,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if (! is_string($ciphertext) || $ciphertext === '' || $tag === '') {
            throw new NotFoundException('File preview not found.');
        }

        return [
            'v' => 1,
            'i' => $this->base64UrlEncode($iv),
            't' => $this->base64UrlEncode($tag),
            'c' => $this->base64UrlEncode($ciphertext),
        ];
    }

    private function hasEncryptionToken(?string $encryptionToken): bool
    {
        return trim((string) $encryptionToken) !== '';
    }

    private function deriveEncryptionKey(?string $encryptionToken): string
    {
        $token = trim((string) $encryptionToken);

        if ($token === '') {
            throw new NotFoundException('File preview not found.');
        }

        $appKey = trim((string) config('app.key'));

        if ($appKey === '') {
            throw new NotFoundException('File preview not found.');
        }

        return hash_hmac('sha256', $token, $appKey, true);
    }

    private function normalizePath(string $path): string
    {
        $normalized = str_replace('\\', '/', trim($path));

        if ($normalized === '' || str_contains($normalized, "\0")) {
            throw new NotFoundException('File preview not found.');
        }

        $segments = [];

        foreach (explode('/', $normalized) as $segment) {
            $segment = trim($segment);

            if ($segment === '') {
                continue;
            }

            if ($segment === '.' || $segment === '..') {
                throw new NotFoundException('File preview not found.');
            }

            $segments[] = $segment;
        }

        if ($segments === []) {
            throw new NotFoundException('File preview not found.');
        }

        return implode('/', $segments);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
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
