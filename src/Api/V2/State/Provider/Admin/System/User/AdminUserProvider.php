<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider d'un utilisateur de l'administration
 */

namespace App\Api\V2\State\Provider\Admin\System\User;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\System\User\AdminUserMapper;
use App\Api\V2\Resource\Admin\System\User\AdminUser;
use App\Api\V2\Security\CurrentUserResolver;
use App\Entity\Admin\System\User;
use App\Service\Api\Admin\System\User\ApiAdminUserService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class AdminUserProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminUserService $userService,
        private CurrentUserResolver $currentUserResolver,
        private TranslatorInterface $translator,
        private RequestStack $requestStack,
        #[Autowire(param: 'app.path.avatar')] private string $avatarPath,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminUser
     * @throws NotFoundException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminUser
    {
        $user = $this->find((int) ($uriVariables['id'] ?? 0));

        // Utilisateur désigné par son IRI dans un corps de requête : seule son identité sert
        if ($context['api_denormalize'] ?? false) {
            $resource = new AdminUser();
            $resource->id = (int) $user->getId();
            return $resource;
        }
        return $this->map($user);
    }

    /**
     * Compte de l'identifiant, partagé avec les processors
     * @param int $id
     * @return User
     * @throws NotFoundException
     */
    public function find(int $id): User
    {
        return $this->userService->find($id) ??
            throw new NotFoundException($this->translator->trans('user.error.not_found', domain: 'user'));
    }

    /**
     * Ressource complète d'un compte, partagée avec les processors
     * @param User $user
     * @return AdminUser
     */
    public function map(User $user): AdminUser
    {
        $mapper = new AdminUserMapper(
            $this->avatarPath,
            (string) $this->requestStack->getCurrentRequest()?->getBasePath(),
        );
        return $mapper->map(
            $user,
            $this->userService->getLastLoginAt($user),
            $this->userService->getUserPermissions($this->currentUserResolver->getUser(), $user),
        );
    }
}
