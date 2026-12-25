<?php

namespace Tests\Modules\IAM\Architecture;

final class IAMSecurityLeakTest extends IamArchitectureTestCase
{
    public function test_resources_do_not_expose_raw_secret_or_token_hash_fields(): void
    {
        $violations = [];
        $needles = [
            'password_hash',
            'token_hash',
            'client_secret_hash',
            'client_secret_encrypted',
        ];

        foreach ($this->phpFiles('app/Modules/IAM/Presentation/Http/Resources') as $file) {
            $contents = file_get_contents($file) ?: '';

            foreach ($needles as $needle) {
                if (str_contains($contents, "'" . $needle . "'") || str_contains($contents, '"' . $needle . '"')) {
                    $violations[] = $file . ' => ' . $needle;
                }
            }
        }

        self::assertSame([], $violations, 'IAM resources must not expose raw password/token/secret hash fields.');
    }

    public function test_log_services_redact_sensitive_keys(): void
    {
        $files = [
            $this->rootPath('app/Modules/IAM/Application/Services/IamAuditLoggerService.php'),
            $this->rootPath('app/Modules/IAM/Application/Services/SecurityEventService.php'),
            $this->rootPath('app/Modules/IAM/Application/Services/IamMongoLogService.php'),
        ];

        $this->assertFilesContainNeedles($files, ['password', 'token', 'secret', '[redacted]'], 'Logging services must keep redaction guards.');
    }
}
