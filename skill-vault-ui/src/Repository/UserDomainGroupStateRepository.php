<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DomainGroup;
use App\Entity\User;
use App\Entity\UserDomainGroupState;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserDomainGroupState>
 */
final class UserDomainGroupStateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserDomainGroupState::class);
    }

    public function findOneByUserAndGroup(User $user, DomainGroup $domainGroup): ?UserDomainGroupState
    {
        return $this->findOneBy(['user' => $user, 'domainGroup' => $domainGroup]);
    }

    /**
     * @return list<UserDomainGroupState>
     */
    public function findAllByUser(User $user): array
    {
        return $this->findBy(['user' => $user]);
    }
}
