<?php

declare(strict_types=1);

namespace App\Controller;

use App\Avatar\AvatarPalette;
use App\Entity\DomainGroup;
use App\Entity\User;
use App\Repository\DomainGroupRepository;
use App\Skill\SkillAccessService;
use App\Skill\SkillFileRepository;
use App\Workflow\WorkflowService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class DomainGroupController extends AbstractController
{
    public function __construct(
        private readonly DomainGroupRepository $domainGroups,
        private readonly SkillFileRepository $skills,
        private readonly SkillAccessService $skillAccess,
        private readonly EntityManagerInterface $entityManager,
        private readonly WorkflowService $workflows,
    ) {
    }

    #[Route(path: '/domain-groups', name: 'app_domain_groups', methods: ['GET'])]
    public function index(#[CurrentUser] User $user): Response
    {
        $skills = $this->skills->findAll();
        $context = $this->skillAccess->contextForUser($user);

        $workflows = $this->workflows;
        $groups = array_map(
            static function (DomainGroup $group) use ($skills, $context, $workflows): array {
                $groupSkills = array_values(array_filter(
                    $skills,
                    static fn (array $skill): bool => $skill['group'] === $group->getName(),
                ));
                $groupSkills = array_map(
                    static function (array $skill) use ($context, $group): array {
                        $skill['enabled'] = $context->isSkillEnabled(
                            \is_string($skill['slug']) ? $skill['slug'] : '',
                            $group->getName(),
                        );

                        return $skill;
                    },
                    $groupSkills,
                );
                $groupSlugs = array_map(
                    static fn (array $skill): string => \is_string($skill['slug']) ? $skill['slug'] : '',
                    $groupSkills,
                );
                $state = $context->groupState($group, $groupSlugs);

                return [
                    'name' => $group->getName(),
                    'description' => $group->getDescription(),
                    'icon' => $group->getIcon(),
                    'color' => $group->getColor(),
                    'skillCount' => \count($groupSkills),
                    'skills' => $groupSkills,
                    'workflows' => $workflows->inGroup($group->getName()),
                    // Access control isn't implemented yet — every group is displayed as
                    // public/editable for now.
                    'access' => ['type' => 'public', 'label' => 'Public', 'scope' => 'All users (Writable)'],
                    'state' => $state,
                    'enabled' => $state === 'enabled',
                ];
            },
            $this->domainGroups->findAll(),
        );

        $ungroupedSkills = array_values(array_filter(
            $skills,
            static fn (array $skill): bool => $skill['group'] === null,
        ));
        $ungroupedSkills = array_map(
            static function (array $skill) use ($context): array {
                $skill['enabled'] = $context->isSkillEnabled(\is_string($skill['slug']) ? $skill['slug'] : '', null);

                return $skill;
            },
            $ungroupedSkills,
        );

        return $this->render('domain_groups/index.html.twig', [
            'user' => $user,
            'groups' => $groups,
            'ungroupedSkills' => $ungroupedSkills,
            'iconOptions' => AvatarPalette::ICONS,
            'colorOptions' => AvatarPalette::COLORS,
        ]);
    }

    #[Route(path: '/domain-groups/{name}', name: 'app_domain_group', methods: ['GET'], priority: -1)]
    public function show(#[CurrentUser] User $user, string $name): Response
    {
        $group = $this->domainGroups->findOneByName($name);
        if ($group === null) {
            throw $this->createNotFoundException('Domain group not found.');
        }

        $context = $this->skillAccess->contextForUser($user);
        $skills = array_map(
            static function (array $skill) use ($context, $name): array {
                $skill['enabled'] = $context->isSkillEnabled(\is_string($skill['slug']) ? $skill['slug'] : '', $name);

                return $skill;
            },
            array_values(array_filter(
                $this->skills->findAll(),
                static fn (array $skill): bool => $skill['group'] === $name,
            )),
        );

        return $this->render('domain_groups/show.html.twig', [
            'user' => $user,
            'group' => $group,
            'skills' => $skills,
            'workflows' => $this->workflows->inGroup($name),
            'state' => $context->groupState($group, array_map(
                static fn (array $skill): string => \is_string($skill['slug']) ? $skill['slug'] : '',
                $skills,
            )),
            // Access control isn't implemented yet; see docs/internal/domain-groups.md.
            'access' => ['type' => 'public', 'label' => 'Public', 'scope' => 'All users (Writable)'],
            'iconOptions' => AvatarPalette::ICONS,
            'colorOptions' => AvatarPalette::COLORS,
        ]);
    }

    #[Route(path: '/domain-groups/{name}/edit', name: 'app_domain_group_update', methods: ['POST'])]
    public function update(#[CurrentUser] User $user, Request $request, string $name): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('edit_group', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $group = $this->domainGroups->findOneByName($name);
        if ($group === null) {
            throw $this->createNotFoundException('Domain group not found.');
        }

        $group->setDescription(trim($request->request->getString('description')) ?: null);
        $group->setIcon($request->request->getString('icon', $group->getIcon()));
        $group->setColor($request->request->getString('color', $group->getColor()));

        $newName = trim($request->request->getString('name'));
        if ($newName !== '' && $newName !== $name) {
            $this->renameGroup($user, $group, $newName);
        }

        $this->entityManager->flush();

        return $this->redirectToRoute('app_domain_group', ['name' => $group->getName()]);
    }

    #[Route(path: '/domain-groups/{name}/rename', name: 'app_domain_group_rename', methods: ['POST'])]
    public function rename(#[CurrentUser] User $user, Request $request, string $name): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('rename_group', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $group = $this->domainGroups->findOneByName($name);
        if ($group === null) {
            throw $this->createNotFoundException('Domain group not found.');
        }

        $newName = trim($request->request->getString('name'));
        if ($newName !== '' && $newName !== $name) {
            $this->renameGroup($user, $group, $newName);
            $this->entityManager->flush();
        }

        return $this->redirectToRoute('app_domain_groups');
    }

    /**
     * Membership is by name (stored in each skill file), so renaming rewrites every member skill.
     * A name already taken by another group is ignored, like on create.
     */
    private function renameGroup(User $user, DomainGroup $group, string $newName): void
    {
        if ($this->domainGroups->findOneByName($newName) !== null) {
            return;
        }

        $oldName = $group->getName();
        foreach ($this->skills->findAll() as $skill) {
            if ($skill['group'] !== $oldName) {
                continue;
            }

            $slug = \is_string($skill['slug']) ? $skill['slug'] : '';
            $this->skills->save(
                $slug,
                [
                    'name' => \is_string($skill['name']) ? $skill['name'] : $slug,
                    'description' => \is_string($skill['description']) ? $skill['description'] : '',
                    'group' => $newName,
                    'icon' => \is_string($skill['icon']) ? $skill['icon'] : 'folder',
                    'color' => \is_string($skill['color']) ? $skill['color'] : 'blue',
                    'content' => \is_string($skill['content']) ? $skill['content'] : '',
                ],
                trim($user->getFirstName() . ' ' . $user->getLastName()),
                $user->getEmail(),
            );
        }

        $group->setName($newName);
    }

    #[Route(path: '/domain-groups/{name}/state', name: 'app_domain_group_set_state', methods: ['POST'])]
    public function setState(#[CurrentUser] User $user, Request $request, string $name): JsonResponse
    {
        if (!$this->isCsrfTokenValid('set_domain_group_state', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $group = $this->domainGroups->findOneByName($name);
        if ($group === null) {
            throw $this->createNotFoundException('Domain group not found.');
        }

        $slugsInGroup = array_values(array_map(
            static fn (array $skill): string => \is_string($skill['slug']) ? $skill['slug'] : '',
            array_filter(
                $this->skills->findAll(),
                static fn (array $skill): bool => $skill['group'] === $name,
            ),
        ));

        $enabled = $request->request->getBoolean('enabled');
        $this->skillAccess->setDomainGroupEnabled($user, $group, $enabled, $slugsInGroup);

        return new JsonResponse(['name' => $name, 'enabled' => $enabled]);
    }

    #[Route(path: '/domain-groups', name: 'app_domain_groups_create', methods: ['POST'])]
    public function create(Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('create_group', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $name = trim($request->request->getString('name'));
        if ($name === '' || $this->domainGroups->findOneByName($name) !== null) {
            return $this->redirectToRoute('app_domain_groups');
        }

        $group = new DomainGroup();
        $group->setName($name);
        $group->setDescription(trim($request->request->getString('description')) ?: null);
        $group->setIcon($request->request->getString('icon', 'folder'));
        $group->setColor($request->request->getString('color', 'blue'));

        $this->entityManager->persist($group);
        $this->entityManager->flush();

        return $this->redirectToRoute('app_domain_groups');
    }

    #[Route(path: '/domain-groups/{name}/delete', name: 'app_domain_groups_delete', methods: ['POST'])]
    public function delete(#[CurrentUser] User $user, Request $request, string $name): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('delete_group', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $group = $this->domainGroups->findOneByName($name);
        if ($group === null) {
            throw $this->createNotFoundException('Domain group not found.');
        }

        foreach ($this->skills->findAll() as $skill) {
            if ($skill['group'] !== $name) {
                continue;
            }

            $slug = \is_string($skill['slug']) ? $skill['slug'] : '';

            $this->skills->save(
                $slug,
                [
                    'name' => \is_string($skill['name']) ? $skill['name'] : $slug,
                    'description' => \is_string($skill['description']) ? $skill['description'] : '',
                    'group' => null,
                    'icon' => \is_string($skill['icon']) ? $skill['icon'] : 'folder',
                    'color' => \is_string($skill['color']) ? $skill['color'] : 'blue',
                    'content' => \is_string($skill['content']) ? $skill['content'] : '',
                ],
                trim($user->getFirstName() . ' ' . $user->getLastName()),
                $user->getEmail(),
            );
        }

        $this->entityManager->remove($group);
        $this->entityManager->flush();

        return $this->redirectToRoute('app_domain_groups');
    }

    #[Route(path: '/domain-groups/move-skill', name: 'app_skill_move_to_group', methods: ['POST'])]
    public function moveSkill(#[CurrentUser] User $user, Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('move_skill', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $slug = $request->request->getString('slug');
        $skill = $this->skills->findBySlug($slug);
        if ($skill === null) {
            throw $this->createNotFoundException('Skill not found.');
        }

        $group = trim($request->request->getString('group'));
        if ($group !== '' && $this->domainGroups->findOneByName($group) === null) {
            $group = '';
        }

        $this->skills->save(
            $slug,
            [
                'name' => \is_string($skill['name']) ? $skill['name'] : $slug,
                'description' => \is_string($skill['description']) ? $skill['description'] : '',
                'group' => $group !== '' ? $group : null,
                'icon' => \is_string($skill['icon']) ? $skill['icon'] : 'folder',
                'color' => \is_string($skill['color']) ? $skill['color'] : 'blue',
                'content' => \is_string($skill['content']) ? $skill['content'] : '',
            ],
            trim($user->getFirstName() . ' ' . $user->getLastName()),
            $user->getEmail(),
        );

        $redirect = $request->request->getString('redirect');

        return $redirect === 'skill'
            ? $this->redirectToRoute('app_skill', ['slug' => $slug])
            : $this->redirectToRoute('app_domain_groups');
    }
}
