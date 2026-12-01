<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserDomainGroupStateRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserDomainGroupStateRepository::class)]
#[ORM\Table(name: 'user_domain_group_states')]
#[ORM\UniqueConstraint(name: 'user_domain_group_states_user_id_domain_group_id_key', columns: ['user_id', 'domain_group_id'])]
final class UserDomainGroupState
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: DomainGroup::class)]
    #[ORM\JoinColumn(name: 'domain_group_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private DomainGroup $domainGroup;

    #[ORM\Column]
    private bool $enabled;

    public function __construct(User $user, DomainGroup $domainGroup, bool $enabled)
    {
        $this->user = $user;
        $this->domainGroup = $domainGroup;
        $this->enabled = $enabled;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getDomainGroup(): DomainGroup
    {
        return $this->domainGroup;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): static
    {
        $this->enabled = $enabled;

        return $this;
    }
}
