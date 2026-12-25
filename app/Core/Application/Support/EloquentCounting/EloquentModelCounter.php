<?php

namespace App\Core\Application\Support\EloquentCounting;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

final class EloquentModelCounter
{
    private const ELOQUENT_PARENTS = [
        'Illuminate\\Database\\Eloquent\\Model',
        'Illuminate\\Foundation\\Auth\\User',
    ];

    public function countInDirectory(string $directory): int
    {
        if (! is_dir($directory)) {
            throw new RuntimeException(sprintf('Path scan tidak ditemukan atau bukan direktori: %s', $directory));
        }

        $paths = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            if (strtolower($file->getExtension()) !== 'php') {
                continue;
            }

            $paths[] = $file->getPathname();
        }

        sort($paths);

        return $this->countInFiles($paths);
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function countInFiles(array $paths): int
    {
        $total = 0;

        foreach ($paths as $path) {
            if (! is_file($path)) {
                continue;
            }

            $contents = file_get_contents($path);

            if ($contents === false) {
                continue;
            }

            $total += $this->countClassesInContents($contents);
        }

        return $total;
    }

    public function countClassesInContents(string $contents): int
    {
        $tokens = token_get_all($contents);
        $namespace = '';
        $uses = [];
        $count = 0;
        $level = 0;
        $tokenCount = count($tokens);

        for ($index = 0; $index < $tokenCount; $index++) {
            $token = $tokens[$index];

            if (! is_array($token)) {
                if ($token === '{') {
                    $level++;
                } elseif ($token === '}') {
                    $level = max(0, $level - 1);
                }

                continue;
            }

            if ($level !== 0) {
                continue;
            }

            if ($token[0] === T_NAMESPACE) {
                $namespace = $this->readQualifiedName($tokens, $index + 1);

                continue;
            }

            if ($token[0] === T_USE) {
                $uses += $this->readUseStatements($tokens, $index + 1);

                continue;
            }

            if ($token[0] === T_CLASS && ! $this->isAnonymousClass($tokens, $index)) {
                if ($this->isAbstractClass($tokens, $index)) {
                    continue;
                }

                $extends = $this->readClassExtends($tokens, $index + 1);

                if ($extends === null) {
                    continue;
                }

                $resolvedParent = $this->resolveName($extends, $namespace, $uses);

                if (in_array($resolvedParent, self::ELOQUENT_PARENTS, true)) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * @param  array<int, mixed>  $tokens
     * @return array<string, string>
     */
    private function readUseStatements(array $tokens, int $startIndex): array
    {
        $statement = '';
        $result = [];
        $tokenCount = count($tokens);

        for ($index = $startIndex; $index < $tokenCount; $index++) {
            $token = $tokens[$index];

            if (! is_array($token) && $token === ';') {
                break;
            }

            if (! is_array($token)) {
                $statement .= $token;

                continue;
            }

            if (in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            if (defined('T_NAME_QUALIFIED') && in_array($token[0], [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE], true)) {
                $statement .= $token[1];

                continue;
            }

            if ($token[0] === T_AS) {
                $statement .= ' as ';

                continue;
            }

            if (in_array($token[0], [T_STRING, T_NS_SEPARATOR], true)) {
                $statement .= $token[1];
            }
        }

        foreach (array_filter(array_map('trim', explode(',', $statement))) as $segment) {
            $normalized = preg_replace('/\s+/', ' ', $segment);

            if (! is_string($normalized) || $normalized === '') {
                continue;
            }

            if (str_starts_with(strtolower($normalized), 'function ') || str_starts_with(strtolower($normalized), 'const ')) {
                continue;
            }

            $parts = preg_split('/\s+as\s+/i', $normalized) ?: [];
            $import = ltrim(trim($parts[0] ?? ''), '\\');

            if ($import === '') {
                continue;
            }

            $alias = trim($parts[1] ?? '');

            if ($alias === '') {
                $segments = explode('\\', $import);
                $alias = end($segments) ?: '';
            }

            if ($alias !== '') {
                $result[$alias] = $import;
            }
        }

        return $result;
    }

    /**
     * @param  array<int, mixed>  $tokens
     */
    private function readQualifiedName(array $tokens, int $startIndex): string
    {
        $name = '';
        $tokenCount = count($tokens);

        for ($index = $startIndex; $index < $tokenCount; $index++) {
            $token = $tokens[$index];

            if (! is_array($token)) {
                if (in_array($token, [';', '{'], true)) {
                    break;
                }

                continue;
            }

            if (in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            if (defined('T_NAME_QUALIFIED') && in_array($token[0], [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE], true)) {
                $name .= $token[1];

                continue;
            }

            if (in_array($token[0], [T_STRING, T_NS_SEPARATOR], true)) {
                $name .= $token[1];

                continue;
            }

            break;
        }

        return ltrim($name, '\\');
    }

    /**
     * @param  array<int, mixed>  $tokens
     */
    private function readClassExtends(array $tokens, int $startIndex): ?string
    {
        $tokenCount = count($tokens);

        for ($index = $startIndex; $index < $tokenCount; $index++) {
            $token = $tokens[$index];

            if (is_array($token) && $token[0] === T_EXTENDS) {
                return $this->readQualifiedName($tokens, $index + 1);
            }

            if (! is_array($token) && $token === '{') {
                break;
            }
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $tokens
     */
    private function isAnonymousClass(array $tokens, int $classIndex): bool
    {
        for ($index = $classIndex - 1; $index >= 0; $index--) {
            $token = $tokens[$index];

            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            return is_array($token) && $token[0] === T_NEW;
        }

        return false;
    }

    /**
     * @param  array<int, mixed>  $tokens
     */
    private function isAbstractClass(array $tokens, int $classIndex): bool
    {
        for ($index = $classIndex - 1; $index >= 0; $index--) {
            $token = $tokens[$index];

            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            return is_array($token) && $token[0] === T_ABSTRACT;
        }

        return false;
    }

    /**
     * @param  array<string, string>  $uses
     */
    private function resolveName(string $name, string $namespace, array $uses): string
    {
        $normalized = ltrim(trim($name), '\\');

        if ($normalized === '') {
            return '';
        }

        if (str_contains($normalized, '\\')) {
            $firstSegment = strtok($normalized, '\\');

            if (is_string($firstSegment) && isset($uses[$firstSegment])) {
                return $uses[$firstSegment] . substr($normalized, strlen($firstSegment));
            }

            return $normalized;
        }

        if (isset($uses[$normalized])) {
            return $uses[$normalized];
        }

        return $namespace !== '' ? $namespace . '\\' . $normalized : $normalized;
    }
}
