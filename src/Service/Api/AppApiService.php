<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Service global pour les API
 */
namespace App\Service\Api;

use App\Entity\Admin\System\User;
use App\Entity\Admin\Content\Page\Page;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\System\Option\SystemOption;
use App\EventListener\ApiLocaleListener;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityRepository;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\AcceptHeader;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

class AppApiService extends AppApiHandlerService
{
    /**
     * Retourne le repository en fonction de l'entité
     * @param string $entity
     * @return EntityRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getRepository(string $entity): EntityRepository
    {
        return $this->getEntityManager()->getRepository($entity);
    }

    /**
     * Retourne une entité en fonction de son id
     * @param string $entity
     * @param int $id
     * @return object|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findOneById(string $entity, int $id): ?object
    {
        return $this->findOneBy($entity, 'id', $id);
    }

    /**
     * Retourne une entité en fonction de son champ et valeur associé
     * @param string $entity
     * @param string $field
     * @param mixed $value
     * @return object|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findOneBy(string $entity, string $field, mixed $value): ?object
    {
        $repo = $this->getRepository($entity);
        return $repo->findOneBy([$field => $value]);
    }

    /**
     * Retourne une entité en fonction de son champ et valeur associé
     * @param string $entity
     * @param array $criteria
     * @return object|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findOneByCriteria(string $entity, array $criteria): ?object
    {
        $repo = $this->getRepository($entity);
        return $repo->findOneBy($criteria);
    }

    /**
     * Retourne une liste d'entité en fonction de critères
     * @param string $entity
     * @param array $criteria
     * @param array $orderBy
     * @param int|null $limit
     * @param int|null $offset
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findBy(
        string $entity,
        array $criteria = [],
        array $orderBy = [],
        ?int $limit = null,
        ?int $offset = null,
    ): array {
        $repo = $this->getRepository($entity);
        return $repo->findBy($criteria, $orderBy, $limit, $offset);
    }

    /**
     * Permet de sauvegarder une entité
     * @param mixed $entity
     * @param bool $flush
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function save(mixed $entity, bool $flush = true): void
    {
        try {
            $repo = $this->getRepository($entity::class);
            $repo->save($entity, $flush);
        } catch (Exception $exception) {
            $this->getLogger()->error($exception->getMessage());
        }
    }

    /**
     * Texte sans espaces autour, null s'il est vide
     * @param string|null $value
     * @param int|null $maxLength longueur au-delà de laquelle le texte est coupé
     * @return string|null
     */
    protected function clean(?string $value, ?int $maxLength = null): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        return $maxLength === null ? $value : mb_substr($value, 0, $maxLength);
    }

    /**
     * Retourne les status de page visibles via l'API, les brouillons sont réservés aux contributeurs
     * @param User|null $user
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getAllowedPageStatus(?User $user = null): array
    {
        if ($user !== null && $this->getSecurity()->isGrantedForUser($user, 'ROLE_CONTRIBUTEUR')) {
            return [PageStatus::PUBLISH->value, PageStatus::DRAFT->value];
        }
        return [PageStatus::PUBLISH->value];
    }

    /**
     * Retourne la langue du contenu : celle demandée si elle est supportée, sinon la première langue supportée
     * de l'en-tête Accept-Language, sinon la langue par défaut du site
     * @param string|null $locale
     * @param string|null $acceptLanguage
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function resolveLocale(?string $locale, ?string $acceptLanguage = null): string
    {
        $supportedLocales = $this->getSupportedLocales();
        if (in_array($locale, $supportedLocales, true)) {
            return $locale;
        }

        foreach (AcceptHeader::fromString($acceptLanguage)->all() as $item) {
            $language = strtolower(explode('-', str_replace('_', '-', $item->getValue()))[0]);
            if ($item->getQuality() > 0 && in_array($language, $supportedLocales, true)) {
                return $language;
            }
        }

        return $this->getDefaultLocale();
    }

    /**
     * Langues du site, dans l'ordre de app.supported_locales
     * @return string[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getLocales(): array
    {
        return $this->getSupportedLocales();
    }

    /**
     * Langue par défaut du site
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getDefaultLocale(): string
    {
        return $this->getSystemOptions()->defaultLanguage();
    }

    /**
     * Langue de la requête en cours de l'API v2, résolue par ApiLocaleListener ; à défaut langue par défaut du site
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getContentLocale(): string
    {
        $locale = $this->getRequestStack()->getCurrentRequest()?->attributes->get(ApiLocaleListener::ATTRIBUTE);
        return is_string($locale) ? $locale : $this->resolveLocale(null);
    }

    /**
     * Indique si une page est accessible via l'API (active et dans un status autorisé)
     * @param Page|null $page
     * @param User|null $user
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function isPageVisible(?Page $page, ?User $user = null): bool
    {
        if ($page === null || $user === null) {
            return $page?->isPublished() ?? false;
        }
        return !$page->isDisabled() && in_array($page->getStatus(), $this->getAllowedPageStatus($user), true);
    }

    /**
     * Permet de vérifier les droits
     * @param array $attributes
     * @param User|null $user
     * @param mixed|null $object
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function isGranted(array $attributes, ?User $user = null, mixed $object = null): bool
    {
        if ($user === null) {
            return false;
        }

        $accessDecisionManager = $this->getAccessDecisionManager();

        $token = new UsernamePasswordToken($user, 'none', $user->getRoles());
        return $accessDecisionManager->decide($token, $attributes, $object);
    }

    /**
     * Date avant laquelle une purge supprime, en jours entiers depuis aujourd'hui
     * @param SystemOption $option option donnant le nombre de jours
     * @return \DateTimeImmutable|null null quand l'option vaut 0 (pas de purge)
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getPurgeLimit(SystemOption $option): ?\DateTimeImmutable
    {
        $days = $this->getSystemOptions()->int($option);
        if ($days === 0) {
            return null;
        }
        return (new \DateTimeImmutable('today'))->modify('-' . $days . ' days');
    }
}
