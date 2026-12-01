<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DomainGroup;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DomainGroup>
 */
final class DomainGroupRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DomainGroup::class);
    }

    /**
     * @return list<DomainGroup>
     */
    public function findAll(): array
    {
        return $this->findBy([], ['name' => 'ASC']);
    }

    public function findOneByName(string $name): ?DomainGroup
    {
        return $this->findOneBy(['name' => $name]);
    }
}
