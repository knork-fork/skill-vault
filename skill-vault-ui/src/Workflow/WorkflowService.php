<?php

declare(strict_types=1);

namespace App\Workflow;

final class WorkflowService
{
    /**
     * Workflows are not implemented yet, so nothing exists or is enabled.
     *
     * @return array{enabled: int, total: int}
     */
    public function summary(): array
    {
        return ['enabled' => 0, 'total' => 0];
    }

    /**
     * Workflows that belong to no domain group. Always empty until workflows exist.
     *
     * @return list<array{name: string}>
     */
    public function ungrouped(): array
    {
        return [];
    }

    /**
     * Workflows inside the given domain group. Always empty until workflows exist.
     *
     * @return list<array{name: string}>
     */
    public function inGroup(string $groupName): array
    {
        return [];
    }
}
