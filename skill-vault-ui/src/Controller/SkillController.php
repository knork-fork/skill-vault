<?php

declare(strict_types=1);

namespace App\Controller;

use App\Avatar\AvatarPalette;
use App\Entity\DomainGroup;
use App\Entity\User;
use App\Repository\DomainGroupRepository;
use App\Skill\PlaceholderService;
use App\Skill\SkillAccessService;
use App\Skill\SkillFileRepository;
use App\Skill\SkillHistoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class SkillController extends AbstractController
{
    public function __construct(
        private readonly SkillFileRepository $skills,
        private readonly DomainGroupRepository $domainGroups,
        private readonly SkillAccessService $skillAccess,
        private readonly SkillHistoryRepository $skillHistory,
        private readonly PlaceholderService $placeholders,
    ) {
    }

    /**
     * @return list<string>
     */
    private function groupNames(): array
    {
        return array_map(
            static fn (DomainGroup $group): string => $group->getName(),
            $this->domainGroups->findAll(),
        );
    }

    #[Route(path: '/skills', name: 'app_skills', methods: ['GET'])]
    public function index(#[CurrentUser] User $user): Response
    {
        $context = $this->skillAccess->contextForUser($user);
        $missing = $this->placeholders->missingForEnabledSkills($user);
        $skills = array_map(
            static function (array $skill) use ($context, $missing): array {
                $slug = \is_string($skill['slug']) ? $skill['slug'] : '';
                $skill['enabled'] = $context->isSkillEnabled(
                    $slug,
                    \is_string($skill['group'] ?? null) ? $skill['group'] : null,
                );
                $skill['missingPlaceholders'] = $missing[$slug] ?? [];

                return $skill;
            },
            $this->skills->findAll(),
        );

        return $this->render('skills/index.html.twig', [
            'user' => $user,
            'skills' => $skills,
            'groupNames' => $this->groupNames(),
        ]);
    }

    #[Route(path: '/skills/new', name: 'app_skills_new', methods: ['GET'])]
    public function new(#[CurrentUser] User $user): Response
    {
        return $this->render('skills/new.html.twig', [
            'user' => $user,
            'groupNames' => $this->groupNames(),
            'iconOptions' => AvatarPalette::ICONS,
            'colorOptions' => AvatarPalette::COLORS,
        ]);
    }

    #[Route(path: '/skills', name: 'app_skills_create', methods: ['POST'])]
    public function create(#[CurrentUser] User $user, Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('create_skill', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $name = trim($request->request->getString('name'));
        if ($name === '') {
            return $this->redirectToRoute('app_skills_new');
        }

        $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '_', trim($name)));
        $slug = trim($slug, '_') ?: 'skill';

        $group = trim($request->request->getString('group'));
        if ($group !== '' && $this->domainGroups->findOneByName($group) === null) {
            $group = '';
        }

        $this->skills->save(
            $slug,
            [
                'name' => $name,
                'description' => trim($request->request->getString('description')),
                'group' => $group !== '' ? $group : null,
                'icon' => $request->request->getString('icon', 'folder'),
                'color' => $request->request->getString('color', 'blue'),
                'content' => $request->request->getString('content'),
            ],
            trim($user->getFirstName() . ' ' . $user->getLastName()),
            $user->getEmail(),
        );

        return $this->redirectToRoute('app_skill', ['slug' => $slug]);
    }

    #[Route(path: '/skills/{slug}', name: 'app_skill', methods: ['GET'])]
    public function show(#[CurrentUser] User $user, string $slug): Response
    {
        $skill = $this->skills->findBySlug($slug);
        if ($skill === null) {
            throw $this->createNotFoundException('Skill not found.');
        }

        $content = \is_string($skill['content'] ?? null) ? $skill['content'] : '';

        return $this->render('skills/show.html.twig', [
            'user' => $user,
            'skill' => $skill,
            'contentHtml' => $this->placeholders->highlight(
                $content,
                $this->placeholders->valuesForUser($user),
                $this->generateUrl('app_settings_env_vars'),
            ),
            'groupNames' => $this->groupNames(),
        ]);
    }

    #[Route(path: '/skills/{slug}/history', name: 'app_skill_history', methods: ['GET'])]
    public function history(string $slug): JsonResponse
    {
        if ($this->skills->findBySlug($slug) === null) {
            throw $this->createNotFoundException('Skill not found.');
        }

        return new JsonResponse($this->skillHistory->findHistory($slug));
    }

    #[Route(path: '/skills/{slug}/history/{commit}/diff', name: 'app_skill_history_diff', methods: ['GET'])]
    public function historyDiff(string $slug, string $commit): JsonResponse
    {
        if ($this->skills->findBySlug($slug) === null) {
            throw $this->createNotFoundException('Skill not found.');
        }

        return new JsonResponse($this->skillHistory->findDiffForCommit($slug, $commit));
    }

    #[Route(path: '/skills/{slug}/history/{commit}/compare', name: 'app_skill_history_compare', methods: ['GET'])]
    public function historyCompare(string $slug, string $commit): JsonResponse
    {
        if ($this->skills->findBySlug($slug) === null) {
            throw $this->createNotFoundException('Skill not found.');
        }

        return new JsonResponse([
            'target' => $this->skillHistory->findFileContentsAtCommit($slug, $commit),
            'current' => $this->skillHistory->findFileContentsAtCommit($slug, 'HEAD'),
        ]);
    }

    #[Route(path: '/skills/{slug}/history/{commit}/file', name: 'app_skill_history_file', methods: ['GET'])]
    public function historyFile(string $slug, string $commit): JsonResponse
    {
        if ($this->skills->findBySlug($slug) === null) {
            throw $this->createNotFoundException('Skill not found.');
        }

        return new JsonResponse($this->skillHistory->findFileContentsAtCommit($slug, $commit));
    }

    #[Route(path: '/skills/{slug}/edit', name: 'app_skill_edit', methods: ['GET'])]
    public function edit(#[CurrentUser] User $user, string $slug): Response
    {
        $skill = $this->skills->findBySlug($slug);
        if ($skill === null) {
            throw $this->createNotFoundException('Skill not found.');
        }

        return $this->render('skills/edit.html.twig', [
            'user' => $user,
            'skill' => $skill,
            'groupNames' => $this->groupNames(),
            'iconOptions' => AvatarPalette::ICONS,
            'colorOptions' => AvatarPalette::COLORS,
        ]);
    }

    #[Route(path: '/skills/{slug}/edit', name: 'app_skill_update', methods: ['POST'])]
    public function update(#[CurrentUser] User $user, Request $request, string $slug): RedirectResponse
    {
        if ($this->skills->findBySlug($slug) === null) {
            throw $this->createNotFoundException('Skill not found.');
        }

        if (!$this->isCsrfTokenValid('edit_skill', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $name = trim($request->request->getString('name'));
        if ($name === '') {
            return $this->redirectToRoute('app_skill_edit', ['slug' => $slug]);
        }

        $group = trim($request->request->getString('group'));
        if ($group !== '' && $this->domainGroups->findOneByName($group) === null) {
            $group = '';
        }

        $this->skills->save(
            $slug,
            [
                'name' => $name,
                'description' => trim($request->request->getString('description')),
                'group' => $group !== '' ? $group : null,
                'icon' => $request->request->getString('icon', 'folder'),
                'color' => $request->request->getString('color', 'blue'),
                'content' => $request->request->getString('content'),
            ],
            trim($user->getFirstName() . ' ' . $user->getLastName()),
            $user->getEmail(),
        );

        return $this->redirectToRoute('app_skill', ['slug' => $slug]);
    }

    #[Route(path: '/skills/{slug}/state', name: 'app_skill_set_state', methods: ['POST'])]
    public function setState(#[CurrentUser] User $user, Request $request, string $slug): JsonResponse
    {
        if (!$this->isCsrfTokenValid('set_skill_state', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $skill = $this->skills->findBySlug($slug);
        if ($skill === null) {
            throw $this->createNotFoundException('Skill not found.');
        }

        $groupName = \is_string($skill['group'] ?? null) ? $skill['group'] : null;
        $group = $groupName !== null ? $this->domainGroups->findOneByName($groupName) : null;

        $siblingSlugs = $groupName !== null
            ? array_values(array_map(
                static fn (array $s): string => \is_string($s['slug']) ? $s['slug'] : '',
                array_filter(
                    $this->skills->findAll(),
                    static fn (array $s): bool => $s['group'] === $groupName,
                ),
            ))
            : [];

        $this->skillAccess->setSkillEnabled($user, $slug, $request->request->getBoolean('enabled'), $group, $siblingSlugs);

        return new JsonResponse(['slug' => $slug, 'enabled' => $request->request->getBoolean('enabled')]);
    }

    #[Route(path: '/skills/{slug}/delete', name: 'app_skill_delete', methods: ['POST'])]
    public function delete(#[CurrentUser] User $user, Request $request, string $slug): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('delete_skill', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $this->skills->delete($slug, trim($user->getFirstName() . ' ' . $user->getLastName()), $user->getEmail());

        $redirect = $request->request->getString('redirect');

        return $this->redirectToRoute($redirect === 'domain_groups' ? 'app_domain_groups' : 'app_skills');
    }
}
