<?php

namespace App\Modules\Akademik\Application\Services\SelfService;

use App\Modules\Chat\Application\Actions\ResolvePrivateConversationAction;
use App\Modules\Chat\Application\Services\ChatActorResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ResolveLecturerAdvisoryChatService
{
    public function __construct(
        private ChatActorResolver $actors,
        private ResolvePrivateConversationAction $resolveConversation,
        private EffectiveLecturerAdvisoryService $advisories,
    ) {}

    /** @return array<string, mixed> */
    public function execute(int $lecturerId, int $studentId, ?Authenticatable $user): array
    {
        $activePeriodId = (int) DB::table('vw_smt_aktif')->value('id');
        $assignment = $activePeriodId > 0
            ? $this->advisories->assignment($lecturerId, $studentId, $activePeriodId)
            : null;

        if ($assignment === null) {
            throw new AuthorizationException('Mahasiswa tidak termasuk dalam perwalian dosen aktif.');
        }

        $targetUserId = DB::table('iam_users_mapping')
            ->where('id_mahasiswa', $studentId)
            ->value('id_iam_users');

        if ($targetUserId === null) {
            throw ValidationException::withMessages([
                'student_id' => 'Mahasiswa belum memiliki akun IAM aktif untuk menggunakan pesan.',
            ]);
        }

        return $this->resolveConversation->execute($this->actors->fromUser($user), [
            'target_actor_id' => (string) $targetUserId,
            'context' => [
                'workspace' => 'lecturer',
                'module' => 'academic-advisory',
                'entity_type' => 'dosen_perwalian',
                'entity_id' => (string) $assignment->id,
                'assignment_id' => (string) $assignment->id,
            ],
        ]);
    }
}
