<?php

namespace Tests\Unit\Modules\Keuangan;

use App\Modules\Keuangan\Presentation\Http\Requests\Tagihan\DeleteMahasiswaBiayaKuliahRequest;
use App\Modules\Keuangan\Presentation\Http\Requests\Tagihan\UpdateMahasiswaBiayaKuliahRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class MahasiswaBiayaKuliahMutationRequestTest extends TestCase
{
    public function test_update_requires_positive_bill_amount(): void
    {
        $rules = (new UpdateMahasiswaBiayaKuliahRequest())->rules();
        self::assertTrue(Validator::make(['tagihan' => 150000], $rules)->passes());
        self::assertTrue(Validator::make(['tagihan' => 0], $rules)->fails());
    }

    public function test_delete_requires_meaningful_notes(): void
    {
        $rules = (new DeleteMahasiswaBiayaKuliahRequest())->rules();
        self::assertTrue(Validator::make(['notes' => 'Tagihan salah input'], $rules)->passes());
        self::assertTrue(Validator::make(['notes' => 'x'], $rules)->fails());
        self::assertTrue(Validator::make([], $rules)->fails());
    }
}
