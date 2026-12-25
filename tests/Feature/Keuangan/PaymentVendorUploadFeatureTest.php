<?php

namespace Tests\Feature\Keuangan;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentVendor;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\KeuanganPaymentVendorUploadDatabase;
use Tests\TestCase;

final class PaymentVendorUploadFeatureTest extends TestCase
{
    use KeuanganPaymentVendorUploadDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpKeuanganPaymentVendorUploadDatabase();
        $this->withoutMiddleware([EnsurePermission::class]);
        config()->set('filesystems.default', 'minio');
        Storage::fake('minio');
    }

    protected function tearDown(): void
    {
        $this->tearDownKeuanganPaymentVendorUploadDatabase();

        parent::tearDown();
    }

    public function test_store_route_saves_real_image_to_file_table_and_storage(): void
    {
        $actor = $this->activeActor();
        $this->logoCategory();

        $response = $this->actingAs($actor, 'api')->post('/api/keuangan/seting/payment-vendor', [
            'vendor' => 'Vendor Gambar',
            'vendor_code' => 'VG-001',
            'id_image_brand_file' => UploadedFile::fake()->image('brand.png', 64, 64),
        ]);

        $response->assertCreated();

        $vendor = MPaymentVendor::query()->firstOrFail();
        $file = File::query()->findOrFail($vendor->id_image_brand);

        self::assertSame('Vendor Gambar', $vendor->vendor);
        self::assertSame(3, (int) $file->id_file_category);
        self::assertSame('logo', FileCategory::query()->findOrFail(3)->path);
        Storage::disk('minio')->assertExists('logo/'.$file->file_src);
        $response->assertJsonPath('data.id_image_brand', $vendor->id_image_brand);
        self::assertIsString($response->json('data.id_image_brand_preview'));
        self::assertStringStartsWith('/api/shared/preview/', (string) $response->json('data.id_image_brand_preview'));
    }

    public function test_update_route_replaces_image_when_new_file_is_sent(): void
    {
        $actor = $this->activeActor();
        $this->logoCategory();

        $vendor = MPaymentVendor::query()->create([
            'vendor' => 'Vendor Lama',
            'vendor_code' => 'VG-OLD',
            'is_active' => true,
        ]);

        $response = $this->actingAs($actor, 'api')->put("/api/keuangan/seting/payment-vendor/{$vendor->id}", [
            'vendor' => 'Vendor Baru',
            'id_image_brand_file' => UploadedFile::fake()->image('brand-new.png', 48, 48),
        ]);

        $response->assertOk();

        $fresh = $vendor->fresh();
        $file = File::query()->findOrFail($fresh->id_image_brand);

        self::assertSame('Vendor Baru', $fresh->vendor);
        self::assertSame(3, (int) $file->id_file_category);
        Storage::disk('minio')->assertExists('logo/'.$file->file_src);
        self::assertIsString($response->json('data.id_image_brand_preview'));
        self::assertStringStartsWith('/api/shared/preview/', (string) $response->json('data.id_image_brand_preview'));
    }

    public function test_update_route_still_accepts_legacy_upload_alias_during_transition(): void
    {
        $actor = $this->activeActor();
        $this->logoCategory();

        $vendor = MPaymentVendor::query()->create([
            'vendor' => 'Vendor Lama',
            'vendor_code' => 'VG-OLD',
            'is_active' => true,
        ]);

        $response = $this->actingAs($actor, 'api')->put("/api/keuangan/seting/payment-vendor/{$vendor->id}", [
            'vendor' => 'Vendor Alias',
            'image_brand_file' => UploadedFile::fake()->image('brand-legacy.png', 48, 48),
        ]);

        $response->assertOk();

        $fresh = $vendor->fresh();
        $file = File::query()->findOrFail($fresh->id_image_brand);

        self::assertSame('Vendor Alias', $fresh->vendor);
        $response->assertJsonPath('data.id_image_brand', $fresh->id_image_brand);
        self::assertIsString($response->json('data.id_image_brand_preview'));
        self::assertStringStartsWith('/api/shared/preview/', (string) $response->json('data.id_image_brand_preview'));
    }

    private function activeActor(): IamUsers
    {
        $actor = new IamUsers;
        $actor->uid = (string) Str::uuid();
        $actor->username = 'tester-'.Str::lower(Str::random(6));
        $actor->email = 'tester-'.Str::lower(Str::random(6)).'@example.test';
        $actor->password_hash = Hash::make('Secret123!');
        $actor->status = 'active';
        $actor->user_type = 'user';
        $actor->is_system = false;
        $actor->is_assignable = true;
        $actor->save();

        return $actor;
    }

    private function logoCategory(): FileCategory
    {
        DB::table('file_category')->updateOrInsert(
            ['id' => 3],
            [
                'category' => 'Logo',
                'description' => null,
                'path' => 'logo',
                'is_generated' => false,
                'need_parse' => false,
                'created_at' => now(),
                'updated_at' => now(),
                'deleted_at' => null,
            ]
        );

        return FileCategory::query()->findOrFail(3);
    }
}
