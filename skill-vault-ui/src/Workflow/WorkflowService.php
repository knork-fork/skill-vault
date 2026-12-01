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
}
