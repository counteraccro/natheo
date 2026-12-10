<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture et écriture des tokens d'API par l'API d'administration, token interne du back-office exclu
 */

namespace App\Service\Api\Admin\System\ApiToken;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\System\ApiToken;
use App\Enum\Admin\System\ApiToken\ApiTokenRole;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use App\Repository\Admin\System\ApiTokenRepository;
use App\Service\Api\AppApiService;
use App\Service\Global\Token\TokenGenerator;
use App\Service\Global\Token\TokenHasher;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminApiTokenService extends AppApiService
{
    /**
     * Page de la collection d'administration (voir ApiTokenRepository::getAdminCollection())
     * @param AdminCollectionQuery $query
     * @param ApiTokenScope|null $scope
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCollection(AdminCollectionQuery $query, ?ApiTokenScope $scope): Paginator
    {
        return $this->getApiTokenRepository()->getAdminCollection($query, $scope);
    }

    /**
     * Token de l'identifiant, null s'il n'existe pas ou s'il est interne
     * @param int $id
     * @return ApiToken|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): ?ApiToken
    {
        $apiToken = $this->getApiTokenRepository()->find($id);
        return $apiToken === null || $apiToken->isInternal() ? null : $apiToken;
    }

    /**
     * Fin de journée de la date AAAA-MM-JJ, null si la date est invalide ou passée
     * @param string $date
     * @return \DateTimeImmutable|null
     */
    public function parseExpiresAt(string $date): ?\DateTimeImmutable
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            return null;
        }
        $parsed = $parsed->setTime(23, 59, 59);
        return $parsed < new \DateTimeImmutable() ? null : $parsed;
    }

    /**
     * Crée un token dont seul le hash de la valeur est enregistré
     * @param string $name
     * @param string|null $comment
     * @param ApiTokenScope $scope
     * @param ApiTokenRole|null $role rôle d'un token public, ignoré pour un token du back-office
     * @param string|null $expiresAt AAAA-MM-JJ, null ou vide sans expiration
     * @param bool $disabled
     * @return array{apiToken: ApiToken, token: string} le token et sa valeur en clair, à rendre une seule fois
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function create(
        string $name,
        ?string $comment,
        ApiTokenScope $scope,
        ?ApiTokenRole $role,
        ?string $expiresAt,
        bool $disabled,
    ): array {
        $token = TokenGenerator::generate();
        $apiToken = (new ApiToken())
            ->setName(trim($name))
            ->setComment($this->clean($comment))
            ->setScope($scope)
            ->setRoles($scope === ApiTokenScope::PUBLIC ? [($role ?? ApiTokenRole::READ)->value] : [])
            ->setExpiresAt($this->toExpiresAt($expiresAt))
            ->setDisabled($disabled)
            ->setToken(TokenHasher::hash($token));
        $this->getApiTokenRepository()->save($apiToken, true);
        return ['apiToken' => $apiToken, 'token' => $token];
    }

    /**
     * Modifie un token, une valeur null restant inchangée ; le type ne change pas
     * @param ApiToken $apiToken
     * @param string|null $name
     * @param string|null $comment vide, le commentaire est effacé
     * @param ApiTokenRole|null $role ignoré pour un token du back-office
     * @param string|null $expiresAt vide, l'expiration est retirée ; la date enregistrée reste inchangée
     * @param bool|null $disabled
     * @return ApiToken
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function update(
        ApiToken $apiToken,
        ?string $name = null,
        ?string $comment = null,
        ?ApiTokenRole $role = null,
        ?string $expiresAt = null,
        ?bool $disabled = null,
    ): ApiToken {
        if ($name !== null) {
            $apiToken->setName(trim($name));
        }
        if ($comment !== null) {
            $apiToken->setComment($this->clean($comment));
        }
        if ($role !== null && $apiToken->getScope() === ApiTokenScope::PUBLIC) {
            $apiToken->setRoles([$role->value]);
        }
        if ($expiresAt !== null && $expiresAt !== $apiToken->getExpiresAt()?->format('Y-m-d')) {
            $apiToken->setExpiresAt($this->toExpiresAt($expiresAt));
        }
        if ($disabled !== null) {
            $apiToken->setDisabled($disabled);
        }
        $this->getApiTokenRepository()->save($apiToken, true);
        return $apiToken;
    }

    /**
     * Supprime un token, les sessions ouvertes avec lui partent avec (clé étrangère en cascade)
     * @param ApiToken $apiToken
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function delete(ApiToken $apiToken): void
    {
        $this->getApiTokenRepository()->remove($apiToken, true);
    }

    /**
     * Nouvelle valeur pour le token, l'ancienne cesse aussitôt de fonctionner
     * @param ApiToken $apiToken
     * @return string valeur en clair, à rendre une seule fois
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function regenerate(ApiToken $apiToken): string
    {
        return $this->getApiTokenService()->regenerateToken($apiToken);
    }

    /**
     * Rôle d'un token public, null pour un token du back-office
     * @param ApiTokenScope $scope
     * @param string[] $roles
     * @return ApiTokenRole|null
     */
    public function getRole(ApiTokenScope $scope, array $roles): ?ApiTokenRole
    {
        if ($scope !== ApiTokenScope::PUBLIC) {
            return null;
        }
        foreach (array_reverse(ApiTokenRole::cases()) as $role) {
            if (in_array($role->value, $roles, true)) {
                return $role;
            }
        }
        return ApiTokenRole::READ;
    }

    /**
     * @param string|null $expiresAt
     * @return \DateTimeImmutable|null
     */
    private function toExpiresAt(?string $expiresAt): ?\DateTimeImmutable
    {
        return $expiresAt === null || $expiresAt === '' ? null : $this->parseExpiresAt($expiresAt);
    }

    /**
     * @param string|null $value
     * @return string|null
     */
    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    /**
     * @return ApiTokenRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getApiTokenRepository(): ApiTokenRepository
    {
        /** @var ApiTokenRepository $repository */
        $repository = $this->getRepository(ApiToken::class);
        return $repository;
    }
}
