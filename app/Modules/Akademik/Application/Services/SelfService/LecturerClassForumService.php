<?php

namespace App\Modules\Akademik\Application\Services\SelfService;

use App\Modules\Chat\Application\Actions\CreateForumAction;
use App\Modules\Chat\Application\Services\ChatActorResolver;
use App\Modules\Chat\Domain\Contracts\ConversationRepository;
use App\Modules\Chat\Domain\ValueObjects\ChatActor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class LecturerClassForumService
{
    private const WORKSPACE = 'lecturer';
    private const MODULE = 'class-discussion';

    public function __construct(
        private ChatActorResolver $actors,
        private CreateForumAction $createForum,
        private ConversationRepository $conversations,
    ) {}

    /** @return array<string, mixed> */
    public function workspace(int $lecturerId, ?Authenticatable $user): array
    {
        $actor = $this->actors->fromUser($user);

        return [
            'active_semester_id' => $this->activeSemesterId(),
            'classes' => $this->activeClasses($lecturerId),
            'topics' => array_map(fn (array $item): array => $this->topic($item), $this->conversations->listForumsByOwnerContext($actor->id, self::WORKSPACE, self::MODULE)),
        ];
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function create(int $lecturerId, array $data, ?Authenticatable $user): array
    {
        $actor = $this->actors->fromUser($user);
        $class = $this->authorizedActiveClass($lecturerId, (int) $data['class_id']);
        $participants = DB::table('krs_mahasiswa_matkul as course_member')
            ->join('krs_mahasiswa as study_plan', 'study_plan.id', '=', 'course_member.id_krs_mahasiswa')
            ->join('iam_users_mapping as mapping', 'mapping.id_mahasiswa', '=', 'study_plan.id_mahasiswa')
            ->join('iam_users as users', 'users.id', '=', 'mapping.id_iam_users')
            ->where('course_member.id_jadwal_kelas_matkul', $class->id)
            ->whereNull('course_member.deleted_at')
            ->whereNull('study_plan.deleted_at')
            ->whereNull('users.deleted_at')
            ->where('users.status', 'active')
            ->distinct()
            ->pluck('users.id')
            ->map(static fn (mixed $id): array => ['actor_id' => (string) $id, 'role' => 'student'])
            ->all();

        if ($participants === []) {
            throw ValidationException::withMessages(['class_id' => 'Kelas belum memiliki mahasiswa dengan akun IAM aktif.']);
        }

        $conversation = $this->createForum->execute($actor, [
            'title' => trim((string) $data['title']),
            'description' => $data['description'] ?? null,
            'context' => [
                'workspace' => self::WORKSPACE,
                'module' => self::MODULE,
                'entity_type' => 'lecturer_class_forum',
                'entity_id' => (string) Str::uuid(),
                'class_id' => (string) $class->id,
                'course_id' => (string) $class->id_matkul,
            ],
            'participant_source' => 'injected',
            'participants' => $participants,
        ]);

        return $this->topic($conversation);
    }

    private function activeSemesterId(): int
    {
        $id = DB::table('vw_smt_aktif')->value('id');
        if ($id === null) throw ValidationException::withMessages(['semester' => 'Semester aktif belum dikonfigurasi.']);
        return (int) $id;
    }

    /** @return array<int, array<string, mixed>> */
    private function activeClasses(int $lecturerId): array
    {
        return DB::table('jadwal_kelas_dosen as lecturer_class')
            ->join('jadwal_kelas_matkul as class', 'class.id', '=', 'lecturer_class.id_jadwal_kelas_matkul')
            ->join('m_matkul as course', 'course.id', '=', 'class.id_matkul')
            ->leftJoin('m_prodi_kelas as class_group', 'class_group.id', '=', 'class.id_prodi_kelas')
            ->leftJoin('m_prodi as study_program', 'study_program.id', '=', 'class.id_prodi')
            ->where('lecturer_class.id_dosen', $lecturerId)
            ->where('class.id_tahun_akademik', $this->activeSemesterId())
            ->whereNull('lecturer_class.deleted_at')
            ->whereNull('class.deleted_at')
            ->selectRaw('class.id, class.id_matkul, course.kode as course_code, course.nama_matkul_ind as course_name, COALESCE(class_group.kelas, class.kelas) as class_name, study_program.prodi as study_program')
            ->distinct()->orderBy('course.nama_matkul_ind')->get()
            ->map(static fn (object $item): array => ['id' => (int) $item->id, 'course_id' => (int) $item->id_matkul, 'course_code' => $item->course_code, 'course_name' => $item->course_name, 'class_name' => $item->class_name, 'study_program' => $item->study_program])
            ->all();
    }

    private function authorizedActiveClass(int $lecturerId, int $classId): object
    {
        $class = DB::table('jadwal_kelas_dosen as lecturer_class')
            ->join('jadwal_kelas_matkul as class', 'class.id', '=', 'lecturer_class.id_jadwal_kelas_matkul')
            ->where('lecturer_class.id_dosen', $lecturerId)
            ->where('class.id', $classId)
            ->where('class.id_tahun_akademik', $this->activeSemesterId())
            ->whereNull('lecturer_class.deleted_at')->whereNull('class.deleted_at')
            ->first(['class.id', 'class.id_matkul']);
        if ($class === null) throw new AuthorizationException('Kelas tidak termasuk penugasan dosen pada semester aktif.');
        return $class;
    }

    /** @param array<string, mixed> $item @return array<string, mixed> */
    private function topic(array $item): array
    {
        return [
            'id' => (string) ($item['_id'] ?? ''),
            'title' => (string) ($item['title'] ?? 'Forum kelas'),
            'description' => $item['description'] ?? null,
            'status' => (string) ($item['status'] ?? 'active'),
            'class_id' => isset($item['context']['class_id']) ? (int) $item['context']['class_id'] : null,
            'course_id' => isset($item['context']['course_id']) ? (int) $item['context']['course_id'] : null,
            'participant_count' => (int) ($item['participant_count'] ?? 0),
            'last_message' => $item['last_message'] ?? null,
            'updated_at' => $item['updated_at'] ?? null,
        ];
    }
}
