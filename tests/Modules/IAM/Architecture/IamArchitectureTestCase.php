<?php

namespace Tests\Modules\IAM\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use FilesystemIterator;

abstract class IamArchitectureTestCase extends TestCase
{
    /**
     * @return array<int, string>
     */
    protected function phpFiles(string $relativePath): array
    {
        $directory = $this->rootPath($relativePath);

        if (! is_dir($directory)) {
            return [];
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! $file instanceof SplFileInfo || ! $file->isFile()) {
                continue;
            }

            if (strtolower($file->getExtension()) !== 'php') {
                continue;
            }

            $files[] = $file->getPathname();
        }

        sort($files);

        return $files;
    }

    protected function rootPath(string $relativePath = ''): string
    {
        $basePath = dirname(__DIR__, 4);

        return $relativePath === ''
            ? $basePath
            : $basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
    }

    protected function readFile(string $path): string
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException(sprintf('Unable to read file: %s', $path));
        }

        return $contents;
    }

    /**
     * @param array<string, string> $patterns
     */
    protected function assertFilesDoNotContainPatterns(array $files, array $patterns, string $message): void
    {
        $violations = [];

        foreach ($files as $file) {
            $contents = $this->readFile($file);
            $lines = preg_split('/\R/', $contents) ?: [];

            foreach ($lines as $lineNumber => $line) {
                foreach ($patterns as $label => $pattern) {
                    if (! preg_match($pattern, $line)) {
                        continue;
                    }

                    $violations[] = sprintf(
                        '%s:%d [%s] %s',
                        str_replace($this->rootPath() . DIRECTORY_SEPARATOR, '', $file),
                        $lineNumber + 1,
                        $label,
                        trim($line)
                    );
                }
            }
        }

        self::assertSame([], $violations, $message . ($violations === [] ? '' : "\n" . implode("\n", $violations)));
    }

    /**
     * @param array<int, string> $needles
     */
    protected function assertFilesContainNeedles(array $files, array $needles, string $message): void
    {
        $violations = [];

        foreach ($files as $file) {
            $contents = $this->readFile($file);

            foreach ($needles as $needle) {
                if (str_contains($contents, $needle)) {
                    continue 2;
                }
            }

            $violations[] = str_replace($this->rootPath() . DIRECTORY_SEPARATOR, '', $file);
        }

        self::assertSame([], $violations, $message . ($violations === [] ? '' : "\n" . implode("\n", $violations)));
    }
}
