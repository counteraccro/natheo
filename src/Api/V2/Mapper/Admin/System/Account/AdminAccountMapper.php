<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion de l'utilisateur de la session en ressource AdminAccount
 */

namespace App\Api\V2\Mapper\Admin\System\Account;

use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\System\Account\AdminAccount;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\User\Role;
use App\Service\Global\User\AvatarUrl;

final readonly class AdminAccountMapper
{
    /**
     * @param string $avatarPath paramètre app.path.avatar
     * @param string $basePath base path de la requête
     */
    public function __construct(private string $avatarPath, private string $basePath = '') {}

    /**
     * @param User $user
     * @param \DateTimeImmutable|null $lastLoginAt
     * @param Permissions $permissions
     * @return AdminAccount
     */
    public function map(User $user, ?\DateTimeImmutable $lastLoginAt, Permissions $permissions): AdminAccount
    {
        $resource = new AdminAccount();
        $resource->id = (int) $user->getId();
        $resource->email = (string) $user->getEmail();
        $resource->login = (string) $user->getLogin();
        $resource->firstname = $user->getFirstname();
        $resource->lastname = $user->getLastname();
        $resource->description = $user->getDescription();
        $resource->role = (Role::highest($user->getRoles()) ?? Role::USER)->getSlug();
        $resource->founder = (bool) $user->isFounder();
        $resource->avatar = AvatarUrl::file($user->getAvatar(), $this->avatarPath, $this->basePath);
        $resource->lastLoginAt = $lastLoginAt?->format(\DateTimeInterface::ATOM);
        $resource->createdAt = $user->getCreatedAt()?->format(\DateTimeInterface::ATOM);
        $resource->updatedAt = $user->getUpdateAt()?->format(\DateTimeInterface::ATOM);
        $resource->permissions = $permissions;
        return $resource;
    }
}
