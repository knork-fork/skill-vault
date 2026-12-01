<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Workflow\WorkflowService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class WorkflowController extends AbstractController
{
    public function __construct(private readonly WorkflowService $workflows)
    {
    }

    #[Route(path: '/workflows', name: 'app_workflows', methods: ['GET'])]
    public function index(#[CurrentUser] User $user): Response
    {
        return $this->render('workflows/index.html.twig', [
            'user' => $user,
        ]);
    }

    /**
     * Workflow summary for the home dashboard.
     */
    #[Route(path: '/api/workflows/summary', name: 'app_workflows_summary', methods: ['GET'])]
    public function summary(): JsonResponse
    {
        return new JsonResponse($this->workflows->summary());
    }

    /**
     * Workflows not assigned to any domain group (shown on the Domain Groups page).
     */
    #[Route(path: '/api/workflows/ungrouped', name: 'app_workflows_ungrouped', methods: ['GET'])]
    public function ungrouped(): JsonResponse
    {
        return new JsonResponse($this->workflows->ungrouped());
    }
}
