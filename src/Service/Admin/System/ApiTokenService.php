<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Service lier à l'objet apiToken
 */

namespace App\Service\Admin\System;

use App\Entity\Admin\System\ApiToken;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use App\Service\Admin\AppAdminService;
use App\Service\Global\Token\TokenGenerator;
use App\Service\Global\Token\TokenHasher;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiTokenService extends AppAdminService
{
    /**
     * Token interne du back-office, créé s'il manque (installation mise à jour sans les fixtures)
     * @return ApiToken
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getInternalBackOfficeToken(): ApiToken
    {
        /** @var ApiToken|null $apiToken */
        $apiToken = $this->findOneBy(ApiToken::class, 'internal', true);
        if ($apiToken !== null) {
            return $apiToken;
        }

        $apiToken = (new ApiToken())
            ->setName('Back-office')
            ->setScope(ApiTokenScope::BACK_OFFICE)
            ->setInternal(true)
            ->setDisabled(false)
            ->setToken(TokenHasher::hash(TokenGenerator::generate()));
        $this->save($apiToken);
        return $apiToken;
    }

    /**
     * Génère un nouveau token pour l'ApiToken, l'ancien devient immédiatement invalide
     * @param ApiToken $apiToken
     * @return string le token en clair, à n'afficher qu'une fois
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function regenerateToken(ApiToken $apiToken): string
    {
        $token = TokenGenerator::generate();
        $apiToken->setToken(TokenHasher::hash($token));
        $apiToken->setLastUsedAt(null);
        $this->save($apiToken);
        return $token;
    }
}
