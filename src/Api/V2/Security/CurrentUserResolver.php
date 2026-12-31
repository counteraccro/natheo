<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Utilisateur, session et token d'API de l'appel à l'API
 */

namespace App\Api\V2\Security;

use App\Api\V2\Exception\ForbiddenException;
use App\Entity\Admin\System\ApiToken;
use App\Entity\Admin\System\User;
use App\Entity\Admin\System\UserSession;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use App\Security\ApiUser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class CurrentUserResolver
{
    public function __construct(private Security $security, private TranslatorInterface $translator) {}

    /**
     * Session de la requête, null pour un appel fait avec un token d'API seul
     * @return UserSession|null
     */
    public function getSession(): ?UserSession
    {
        return $this->getApiUser()?->getSession();
    }

    /**
     * Session de la requête, pour une opération réservée à un access token de session
     * @return UserSession
     * @throws ForbiddenException pour un appel fait avec un token d'API seul
     */
    public function requireSession(): UserSession
    {
        return $this->getSession() ??
            throw new ForbiddenException($this->translator->trans('api_errors.session.required', domain: 'api_errors'));
    }

    /**
     * Utilisateur de la session de la requête, null pour un appel fait avec un token d'API seul
     * @return User|null
     */
    public function getUser(): ?User
    {
        return $this->getApiUser()?->getUser();
    }

    /**
     * Token d'API de la requête, celui de la session pour un access token utilisateur
     * @return ApiToken|null
     */
    public function getApiToken(): ?ApiToken
    {
        return $this->getApiUser()?->getApiToken();
    }

    /**
     * Session ouverte par le site public, et non par le back-office
     * @return bool
     */
    public function isSiteSession(): bool
    {
        return $this->getSession()?->getApiToken()?->getScope() === ApiTokenScope::PUBLIC;
    }

    /**
     * Utilisateur de sécurité du pare-feu API, null hors d'un appel à l'API
     * @return ApiUser|null
     */
    private function getApiUser(): ?ApiUser
    {
        $user = $this->security->getUser();
        return $user instanceof ApiUser ? $user : null;
    }
}
