<?php

namespace Tests\Feature\PMB;

use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use App\Modules\PMB\Infrastructure\Eloquent\Register\PmbCalonDokumen;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\FileCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\PmbCalonDokumenUploadDatabase;
use Tests\TestCase;

final class RegisterDokumenUploadFeatureTest extends TestCase
{
    use PmbCalonDokumenUploadDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPmbCalonDokumenUploadDatabase();
        $this->withoutMiddleware([EnsurePermission::class]);
        config()->set('filesystems.default', 'local');
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        $this->tearDownPmbCalonDokumenUploadDatabase();

        parent::tearDown();
    }

    public function test_store_route_can_create_document_with_uploaded_file(): void
    {
        $actor = $this->activeActor();
        $category = $this->category('documents/pmb');
        $calonId = $this->createCalon();
        $mahasiswaId = $this->createMahasiswa();

        $response = $this->actingAs($actor, 'api')->post('/api/pmb/register/dokumen', [
            'id_pmb_calon' => $calonId,
            'id_kategori' => $category->id,
            'upload_file' => UploadedFile::fake()->create('ktp.pdf', 64, 'application/pdf'),
            'notes' => 'dokumen calon',
            'id_mahasiswa' => $mahasiswaId,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id_pmb_calon', $calonId)
            ->assertJsonPath('data.id_mahasiswa', $mahasiswaId)
            ->assertJsonPath('data.notes', 'dokumen calon');

        $dokumen = PmbCalonDokumen::query()->firstOrFail();
        $file = File::query()->findOrFail($dokumen->id_file);

        self::assertSame($category->id, $file->id_file_category);
        self::assertSame($mahasiswaId, $dokumen->id_mahasiswa);
        Storage::disk('local')->assertExists('documents/pmb/'.$file->file_src);
    }

    public function test_update_route_can_replace_uploaded_file_and_delete_old_object(): void
    {
        $actor = $this->activeActor();
        $oldCategory = $this->category('documents/old');
        $newCategory = $this->category('documents/new', false);
        $calonId = $this->createCalon();
        $file = File::query()->create([
            'file_src' => 'old.pdf',
            'file_size' => '12',
            'file_type' => 'application/pdf',
            'id_file_category' => $oldCategory->id,
            'doc_id' => '43a01c06-9732-4422-b478-f0bdf08667f3',
            'completed_parse' => true,
            'need_parse' => true,
        ]);
        $dokumen = PmbCalonDokumen::query()->create([
            'id_pmb_calon' => $calonId,
            'id_file' => $file->id,
            'notes' => 'lama',
        ]);

        Storage::disk('local')->put('documents/old/old.pdf', 'old-content');

        $response = $this->actingAs($actor, 'api')->put("/api/pmb/register/dokumen/{$dokumen->id}", [
            'id_kategori' => $newCategory->id,
            'upload_file' => UploadedFile::fake()->create('new.pdf', 72, 'application/pdf'),
            'notes' => 'baru',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $dokumen->id)
            ->assertJsonPath('data.notes', 'baru');

        $freshFile = $file->fresh();

        self::assertSame($file->id, $freshFile->id);
        self::assertSame($newCategory->id, $freshFile->id_file_category);
        self::assertSame('43a01c06-9732-4422-b478-f0bdf08667f3', $freshFile->doc_id);
        self::assertTrue((bool) $freshFile->completed_parse);
        Storage::disk('local')->assertMissing('documents/old/old.pdf');
        Storage::disk('local')->assertExists('documents/new/'.$freshFile->file_src);
    }

    public function test_store_route_rejects_invalid_upload_payload(): void
    {
        $actor = $this->activeActor();
        $calonId = $this->createCalon();

        $response = $this->actingAs($actor, 'api')->postJson('/api/pmb/register/dokumen', [
            'id_pmb_calon' => $calonId,
            'id_kategori' => 999,
            'upload_file' => 'not-a-file',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['id_kategori', 'upload_file']);
    }

    public function test_store_route_preserves_authorization_behavior(): void
    {
        $actor = $this->inactiveActor();
        $category = $this->category('documents/pmb');
        $calonId = $this->createCalon();

        $response = $this->actingAs($actor, 'api')->post('/api/pmb/register/dokumen', [
            'id_pmb_calon' => $calonId,
            'id_kategori' => $category->id,
            'upload_file' => UploadedFile::fake()->create('ktp.pdf', 64, 'application/pdf'),
        ]);

        $response->assertForbidden();
    }

    private function activeActor(): IamUsers
    {
        return $this->makeActor('active');
    }

    private function inactiveActor(): IamUsers
    {
        return $this->makeActor('inactive');
    }

    private function makeActor(string $status): IamUsers
    {
        $actor = new IamUsers;
        $actor->uid = (string) Str::uuid();
        $actor->username = 'tester-'.Str::lower(Str::random(4));
        $actor->email = 'tester-'.Str::lower(Str::random(4)).'@example.test';
        $actor->password_hash = Hash::make('Secret123!');
        $actor->status = $status;
        $actor->user_type = 'user';
        $actor->is_system = false;
        $actor->is_assignable = true;
        $actor->save();

        return $actor;
    }

    private function category(string $path, bool $needParse = true): FileCategory
    {
        return FileCategory::query()->create([
            'category' => 'PMB',
            'path' => $path,
            'need_parse' => $needParse,
        ]);
    }

    private function createCalon(): int
    {
        return (int) \DB::table('pmb_calon')->insertGetId([
            'nomor' => 'CALON-'.Str::upper(Str::random(6)),
            'nama_lengkap' => 'Tester PMB',
        ]);
    }

    private function createMahasiswa(): int
    {
        return (int) \DB::table('mahasiswa')->insertGetId([]);
    }
}
