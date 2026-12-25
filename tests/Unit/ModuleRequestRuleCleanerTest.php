<?php

namespace Tests\Unit;

use App\Core\Application\Support\Patching\ModuleRequestRuleCleaner;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class ModuleRequestRuleCleanerTest extends TestCase
{
    public function test_it_comments_target_rules_in_store_and_update_requests(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/request-rule-cleaner-'.bin2hex(random_bytes(6));
        $requestDir = $basePath.'/app/Modules/Keuangan/Presentation/Http/Requests/Seting';

        $filesystem->ensureDirectoryExists($requestDir);

        $contents = <<<'PHP'
<?php

final class StoreMBeasiswaRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string'],
            'id' => ['prohibited'],
            'created_at' => ['prohibited'],
            'updated_at' => ['prohibited'],
            'deleted_at' => ['prohibited'],
        ];
    }
}
PHP;

        $filesystem->put($requestDir.'/StoreMBeasiswaRequest.php', $contents);
        $filesystem->put($requestDir.'/UpdateMBeasiswaRequest.php', str_replace('StoreMBeasiswaRequest', 'UpdateMBeasiswaRequest', $contents));

        $cleaner = new ModuleRequestRuleCleaner(
            files: $filesystem,
            basePath: $basePath,
        );

        $result = $cleaner->cleanModule('Keuangan');

        self::assertCount(2, $result->written);

        $store = $filesystem->get($requestDir.'/StoreMBeasiswaRequest.php');
        self::assertStringContainsString("// 'id' => ['prohibited'],", $store);
        self::assertStringContainsString("// 'created_at' => ['prohibited'],", $store);
        self::assertStringContainsString("// 'updated_at' => ['prohibited'],", $store);
        self::assertStringContainsString("// 'deleted_at' => ['prohibited'],", $store);
        self::assertStringNotContainsString("\n            'id' => ['prohibited'],", $store);
    }

    public function test_it_skips_non_scaffold_v4_requests_and_already_cleaned_files(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/request-rule-cleaner-skip-'.bin2hex(random_bytes(6));
        $requestDir = $basePath.'/app/Modules/Keuangan/Presentation/Http/Requests';

        $filesystem->ensureDirectoryExists($requestDir);

        $filesystem->put($requestDir.'/StoreCustomRequest.php', <<<'PHP'
<?php

final class StoreCustomRequest
{
    public function rules(): array
    {
        return [
            'id' => ['prohibited'],
        ];
    }
}
PHP);

        $filesystem->put($requestDir.'/UpdateMBeasiswaRequest.php', <<<'PHP'
<?php

final class UpdateMBeasiswaRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function rules(): array
    {
        return [
            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }
}
PHP);

        $cleaner = new ModuleRequestRuleCleaner(
            files: $filesystem,
            basePath: $basePath,
        );

        $result = $cleaner->cleanModule('Keuangan');

        self::assertSame([], $result->written);
        self::assertCount(2, $result->skipped);
    }

    public function test_it_only_plans_changes_for_dry_run(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/request-rule-cleaner-dry-run-'.bin2hex(random_bytes(6));
        $requestDir = $basePath.'/app/Modules/Keuangan/Presentation/Http/Requests';

        $filesystem->ensureDirectoryExists($requestDir);

        $original = <<<'PHP'
<?php

final class StoreMBeasiswaRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function rules(): array
    {
        return [
            'id' => ['prohibited'],
            'created_at' => ['prohibited'],
            'updated_at' => ['prohibited'],
            'deleted_at' => ['prohibited'],
        ];
    }
}
PHP;

        $filesystem->put($requestDir.'/StoreMBeasiswaRequest.php', $original);

        $cleaner = new ModuleRequestRuleCleaner(
            files: $filesystem,
            basePath: $basePath,
        );

        $result = $cleaner->cleanModule('Keuangan', true);

        self::assertCount(1, $result->planned);
        self::assertSame($original, $filesystem->get($requestDir.'/StoreMBeasiswaRequest.php'));
    }
}
