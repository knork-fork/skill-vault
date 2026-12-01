<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\DomainGroup;
use App\Entity\User;
use App\Repository\DomainGroupRepository;
use App\Skill\SkillAccessService;
use App\Skill\SkillFileRepository;
use App\Support\QuoteRepository;
use App\Workflow\WorkflowService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class HomeController extends AbstractController
{
    public function __construct(
        private readonly SkillFileRepository $skills,
        private readonly DomainGroupRepository $domainGroups,
        private readonly SkillAccessService $skillAccess,
        private readonly QuoteRepository $quotes,
        private readonly WorkflowService $workflows,
    ) {
    }

    #[Route(path: '/', name: 'app_home', methods: ['GET'])]
    public function __invoke(#[CurrentUser] User $user): Response
    {
        $skills = $this->skills->findAll();
        $groups = $this->domainGroups->findAll();

        $context = $this->skillAccess->contextForUser($user);
        $enabledSkillsCount = 0;
        foreach ($skills as $skill) {
            $enabled = $context->isSkillEnabled(
                \is_string($skill['slug']) ? $skill['slug'] : '',
                \is_string($skill['group'] ?? null) ? $skill['group'] : null,
            );
            if ($enabled) {
                ++$enabledSkillsCount;
            }
        }

        $topGroups = array_map(
            static function (DomainGroup $group) use ($skills): array {
                $skillCount = 0;
                foreach ($skills as $skill) {
                    if ($skill['group'] === $group->getName()) {
                        ++$skillCount;
                    }
                }

                return [
                    'name' => $group->getName(),
                    'icon' => $group->getIcon(),
                    'color' => $group->getColor(),
                    'skillCount' => $skillCount,
                ];
            },
            \array_slice($groups, 0, 4),
        );

        return $this->render('home/index.html.twig', [
            'user' => $user,
            'totalSkills' => \count($skills),
            'enabledSkillsCount' => $enabledSkillsCount,
            'totalGroups' => \count($groups),
            'topGroups' => $topGroups,
            'workflows' => $this->workflows->summary(),
            'quote' => $this->quotes->random(),
        ]);
    }
}
