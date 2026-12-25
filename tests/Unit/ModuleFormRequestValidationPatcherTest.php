<?php

namespace Tests\Unit;

use App\Core\Application\Support\Patching\ModuleFormRequestValidationPatcher;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\FakeFillablePatchSchemaInspector;
use Tests\TestCase;

final class ModuleFormRequestValidationPatcherTest extends TestCase
{
    public function test_it_patches_store_update_and_bulk_request_requiredness_from_schema(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/request-validation-patcher-'.bin2hex(random_bytes(6));
        $requestDir = $basePath.'/app/Modules/Keuangan/Presentation/Http/Requests';
        $eloquentDir = $basePath.'/app/Modules/Keuangan/Infrastructure/Eloquent';

        $filesystem->ensureDirectoryExists($requestDir);
        $filesystem->ensureDirectoryExists($eloquentDir);

        $filesystem->put($eloquentDir.'/MBeasiswa.php', <<<'PHP'
<?php

namespace App\Modules\Keuangan\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

class MBeasiswa extends Model
{
    protected $table = 'm_beasiswa';
}
PHP);

        $filesystem->put($requestDir.'/StoreMBeasiswaRequest.php', <<<'PHP'
<?php

final class StoreMBeasiswaRequest
{
    public function rules(): array
    {
        return [
            'beasiswa' => ['sometimes', 'nullable', 'string', 'max:100'],
            'id_jenis_beasiswa' => ['required', 'integer', Rule::exists('m_jenis_beasiswa', 'id')->whereNull('deleted_at')],
            'is_active' => ['required', 'boolean'],
            'id' => ['prohibited'],
        ];
    }
}
PHP);

        $filesystem->put($requestDir.'/UpdateMBeasiswaRequest.php', <<<'PHP'
<?php

final class UpdateMBeasiswaRequest
{
    public function rules(): array
    {
        return [
            'beasiswa' => ['required', 'string', 'max:100'],
            'id_jenis_beasiswa' => ['required', 'integer', Rule::exists('m_jenis_beasiswa', 'id')->whereNull('deleted_at')],
            'is_active' => ['required', 'nullable', 'boolean'],
        ];
    }
}
PHP);

        $filesystem->put($requestDir.'/BulkUpsertMBeasiswaRequest.php', <<<'PHP'
<?php

final class BulkUpsertMBeasiswaRequest
{
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('m_beasiswa', 'id')],
            'items.*.beasiswa' => ['required', 'nullable', 'string', 'max:100'],
            'items.*.id_jenis_beasiswa' => ['required', 'integer', Rule::exists('m_jenis_beasiswa', 'id')->whereNull('deleted_at')],
            'items.*.is_active' => ['required', 'boolean'],
        ];
    }
}
PHP);

        $patcher = new ModuleFormRequestValidationPatcher(
            inspector: new FakeFillablePatchSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
        );

        $result = $patcher->patchModule('Keuangan');

        self::assertCount(3, $result->written);

        $store = $filesystem->get($requestDir.'/StoreMBeasiswaRequest.php');
        self::assertStringContainsString("'beasiswa' => ['required', 'string', 'max:100'],", $store);
        self::assertStringContainsString("'id_jenis_beasiswa' => ['sometimes', 'nullable', 'integer', Rule::exists('m_jenis_beasiswa', 'id')->whereNull('deleted_at')],", $store);
        self::assertStringContainsString("'is_active' => ['sometimes', 'nullable', 'boolean'],", $store);
        self::assertStringContainsString("'id' => ['prohibited'],", $store);

        $update = $filesystem->get($requestDir.'/UpdateMBeasiswaRequest.php');
        self::assertStringContainsString("'beasiswa' => ['sometimes', 'string', 'max:100'],", $update);
        self::assertStringContainsString("'id_jenis_beasiswa' => ['sometimes', 'nullable', 'integer', Rule::exists('m_jenis_beasiswa', 'id')->whereNull('deleted_at')],", $update);
        self::assertStringContainsString("'is_active' => ['sometimes', 'nullable', 'boolean'],", $update);

        $bulk = $filesystem->get($requestDir.'/BulkUpsertMBeasiswaRequest.php');
        self::assertStringContainsString("'items.*.id' => ['sometimes', 'integer', Rule::exists('m_beasiswa', 'id')],", $bulk);
        self::assertStringContainsString("'items.*.beasiswa' => ['sometimes', 'string', 'max:100'],", $bulk);
        self::assertStringContainsString("'items.*.id_jenis_beasiswa' => ['sometimes', 'nullable', 'integer', Rule::exists('m_jenis_beasiswa', 'id')->whereNull('deleted_at')],", $bulk);
        self::assertStringContainsString("'items.*.is_active' => ['sometimes', 'nullable', 'boolean'],", $bulk);
    }

    public function test_it_only_plans_request_changes_for_dry_run(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/request-validation-patcher-dry-run-'.bin2hex(random_bytes(6));
        $requestDir = $basePath.'/app/Modules/Keuangan/Presentation/Http/Requests';
        $eloquentDir = $basePath.'/app/Modules/Keuangan/Infrastructure/Eloquent';

        $filesystem->ensureDirectoryExists($requestDir);
        $filesystem->ensureDirectoryExists($eloquentDir);

        $filesystem->put($eloquentDir.'/MBeasiswa.php', <<<'PHP'
<?php

use Illuminate\Database\Eloquent\Model;

class MBeasiswa extends Model
{
    protected $table = 'm_beasiswa';
}
PHP);

        $original = <<<'PHP'
<?php
final class StoreMBeasiswaRequest
{
    public function rules(): array
    {
        return [
            'beasiswa' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
PHP;
        $filesystem->put($requestDir.'/StoreMBeasiswaRequest.php', $original);

        $patcher = new ModuleFormRequestValidationPatcher(
            inspector: new FakeFillablePatchSchemaInspector(),
            files: $filesystem,
            basePath: $basePath,
        );

        $result = $patcher->patchModule('Keuangan', true);

        self::assertCount(1, $result->planned);
        self::assertSame($original, $filesystem->get($requestDir.'/StoreMBeasiswaRequest.php'));
    }
}
