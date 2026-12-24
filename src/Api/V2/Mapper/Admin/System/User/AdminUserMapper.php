<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'un utilisateur, ou d'une ligne de la collection, en ressource AdminUser
 */

namespace App\Api\V2\Mapper\Admin\System\User;

use App\Api\V2\Output\Admin\System\User\AdminUserPermissions;
use App\Api\V2\Resource\Admin\System\User\AdminUser;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\User\Role;
use App\Service\Global\User\AvatarUrl;

final readonly class AdminUserMapper
{
    /**
     * @param string $avatarPath paramètre app.path.avatar
     * @param string $basePath base path de la requête
     */
    public function __construct(private string $avatarPath, private string $basePath = '') {}

    /**
     * Ressource d'un compte chargé
     * @param User $user
     * @param \DateTimeImmutable|null $lastLoginAt
     * @param AdminUserPermissions $permissions
     * @return AdminUser
     */
    public function map(User $user, ?\DateTimeImmutable $lastLoginAt, AdminUserPermissions $permissions): AdminUser
    {
        return $this->mapSummary(
            [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'login' => $user->getLogin(),
                'firstname' => $user->getFirstname(),
                'lastname' => $user->getLastname(),
                'roles' => $user->getRoles(),
                'disabled' => $user->isDisabled(),
                'founder' => $user->isFounder(),
                'anonymous' => $user->isAnonymous(),
                'avatar' => $user->getAvatar(),
                'createdAt' => $user->getCreatedAt(),
                'updateAt' => $user->getUpdateAt(),
            ],
            $lastLoginAt,
            $permissions,
        );
    }

    /**
     * Ressource d'une ligne de la collection (voir UserRepository::getAdminCollection())
     * @param array<string, mixed> $row
     * @param \DateTimeImmutable|null $lastLoginAt
     * @param AdminUserPermissions $permissions
     * @return AdminUser
     */
    public function mapSummary(
        array $row,
        ?\DateTimeImmutable $lastLoginAt,
        AdminUserPermissions $permissions,
    ): AdminUser {
        $anonymous = (bool) $row['anonymous'];
        $resource = new AdminUser();
        $resource->id = (int) $row['id'];
        $resource->email = $anonymous ? null : $row['email'];
        $resource->login = (string) $row['login'];
        $resource->firstname = $row['firstname'];
        $resource->lastname = $row['lastname'];
        $resource->role = (Role::highest((array) $row['roles']) ?? Role::USER)->getSlug();
        $resource->disabled = (bool) $row['disabled'];
        $resource->founder = (bool) $row['founder'];
        $resource->anonymous = $anonymous;
        $resource->avatar = AvatarUrl::file($row['avatar'], $this->avatarPath, $this->basePath);
        $resource->lastLoginAt = $lastLoginAt?->format(\DateTimeInterface::ATOM);
        $resource->createdAt = $row['createdAt']?->format(\DateTimeInterface::ATOM);
        $resource->updatedAt = $row['updateAt']?->format(\DateTimeInterface::ATOM);
        $resource->permissions = $permissions;
        return $resource;
    }
}
