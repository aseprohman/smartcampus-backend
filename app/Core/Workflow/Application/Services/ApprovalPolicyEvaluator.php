<?php

namespace App\Core\Workflow\Application\Services;

final class ApprovalPolicyEvaluator
{
    /** @param list<object> $assignments */
    public function approved(string $policy, ?int $quorumRequired, array $assignments): bool
    {
        $approved = count(array_filter($assignments, static fn (object $item): bool => $item->status === 'approved'));
        $pending = count(array_filter($assignments, static fn (object $item): bool => $item->status === 'pending'));
        $total = count($assignments);

        return match ($policy) {
            'any' => $approved >= 1,
            'quorum' => $approved >= max(1, (int) $quorumRequired),
            default => $total > 0 && $approved === $total && $pending === 0,
        };
    }

    /** @param list<object> $assignments */
    public function irreversiblyRejected(string $policy, ?int $quorumRequired, array $assignments): bool
    {
        $approved = count(array_filter($assignments, static fn (object $item): bool => $item->status === 'approved'));
        $pending = count(array_filter($assignments, static fn (object $item): bool => $item->status === 'pending'));

        return match ($policy) {
            'any' => $pending === 0 && $approved === 0,
            'quorum' => ($approved + $pending) < max(1, (int) $quorumRequired),
            default => count(array_filter($assignments, static fn (object $item): bool => $item->status === 'rejected')) > 0,
        };
    }
}
