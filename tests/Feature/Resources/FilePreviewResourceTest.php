<?php

namespace Tests\Feature\Resources;

use App\Modules\Keuangan\Infrastructure\Eloquent\PMB\PmbBiayaPembayaran;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentVendor;
use App\Modules\Keuangan\Infrastructure\Eloquent\Tagihan\MahasiswaBiayaPembayaran;
use App\Modules\Keuangan\Presentation\Http\Resources\PMB\PmbBiayaPembayaranResource;
use App\Modules\Keuangan\Presentation\Http\Resources\Seting\MPaymentVendorResource;
use App\Modules\Keuangan\Presentation\Http\Resources\Tagihan\MahasiswaBiayaPembayaranResource;
use App\Modules\PMB\Infrastructure\Eloquent\Portal\PmbSlider;
use App\Modules\PMB\Infrastructure\Eloquent\Register\PmbCalonDokumen;
use App\Modules\PMB\Presentation\Http\Resources\Portal\SliderResource;
use App\Modules\PMB\Presentation\Http\Resources\Register\CalonDokumenResource;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use Illuminate\Http\Request;
use Tests\TestCase;

final class FilePreviewResourceTest extends TestCase
{
    public function test_payment_vendor_resource_contains_id_image_brand_preview(): void
    {
        $file = $this->makeFile(11);
        $resource = MPaymentVendorResource::make(
            tap(new MPaymentVendor([
                'id' => 10,
                'vendor' => 'Vendor A',
                'id_image_brand' => $file->id,
            ]), fn (MPaymentVendor $model) => $model->setRelation('imageBrand', $file))
        );

        self::assertStringStartsWith('/api/shared/preview/', (string) $resource->toArray(Request::create('/'))['id_image_brand_preview']);
    }

    public function test_slider_resource_contains_id_file_banner_preview(): void
    {
        $file = $this->makeFile(12);
        $resource = SliderResource::make(
            tap(new PmbSlider([
                'id' => 10,
                'id_file_banner' => $file->id,
            ]), fn (PmbSlider $model) => $model->setRelation('fileBanner', $file))
        );

        self::assertStringStartsWith('/api/shared/preview/', (string) $resource->toArray(Request::create('/'))['id_file_banner_preview']);
    }

    public function test_calon_dokumen_resource_contains_id_file_preview(): void
    {
        $file = $this->makeFile(13);
        $resource = CalonDokumenResource::make(
            tap(new PmbCalonDokumen([
                'id' => 10,
                'id_file' => $file->id,
            ]), fn (PmbCalonDokumen $model) => $model->setRelation('file', $file))
        );

        self::assertStringStartsWith('/api/shared/preview/', (string) $resource->toArray(Request::create('/'))['id_file_preview']);
    }

    public function test_payment_resources_contain_id_file_bukti_preview(): void
    {
        $file = $this->makeFile(14);

        $pmbResource = PmbBiayaPembayaranResource::make(
            tap(new PmbBiayaPembayaran([
                'id' => 10,
                'id_file_bukti' => $file->id,
            ]), fn (PmbBiayaPembayaran $model) => $model->setRelation('fileBukti', $file))
        );
        $mahasiswaResource = MahasiswaBiayaPembayaranResource::make(
            tap(new MahasiswaBiayaPembayaran([
                'id' => 10,
                'id_file_bukti' => $file->id,
            ]), fn (MahasiswaBiayaPembayaran $model) => $model->setRelation('fileBukti', $file))
        );

        self::assertStringStartsWith('/api/shared/preview/', (string) $pmbResource->toArray(Request::create('/'))['id_file_bukti_preview']);
        self::assertStringStartsWith('/api/shared/preview/', (string) $mahasiswaResource->toArray(Request::create('/'))['id_file_bukti_preview']);
    }

    private function makeFile(int $id): File
    {
        $file = new File([
            'file_src' => 'preview.png',
            'id_file_category' => 3,
        ]);
        $file->id = $id;

        return $file;
    }
}
