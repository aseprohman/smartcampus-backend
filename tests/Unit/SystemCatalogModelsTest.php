<?php

namespace Tests\Unit;

use App\Core\Infrastructure\Eloquent\SystemFeature;
use App\Core\Infrastructure\Eloquent\SystemModule;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

final class SystemCatalogModelsTest extends TestCase
{
    public function test_system_module_exposes_features_relation(): void
    {
        $module = new SystemModule();
        $relation = $module->features();

        self::assertInstanceOf(HasMany::class, $relation);
        self::assertSame(SystemFeature::class, $relation->getRelated()::class);
    }

    public function test_system_feature_exposes_module_relation_and_casts_description(): void
    {
        $feature = new SystemFeature();
        $feature->forceFill([
            'description' => [
                'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\UserController' => 'Endpoint IAM untuk User.',
            ],
        ]);

        $relation = $feature->module();

        self::assertInstanceOf(BelongsTo::class, $relation);
        self::assertSame(SystemModule::class, $relation->getRelated()::class);
        self::assertIsArray($feature->description);
        self::assertSame(
            'Endpoint IAM untuk User.',
            $feature->description['App\\Modules\\IAM\\Presentation\\Http\\Controllers\\UserController'] ?? null
        );
    }
}
