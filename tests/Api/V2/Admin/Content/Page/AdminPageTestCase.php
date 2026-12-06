<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Aides communes aux tests des opérations d'administration des pages
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Notification;
use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Service\Admin\System\OptionSystemService;
use App\Tests\Api\V2\AppApiV2TestCase;

abstract class AdminPageTestCase extends AppApiV2TestCase
{
    /**
     * Page traduite dans les trois langues : $title en français, « $title en » et « $title es » ailleurs
     * @param User|null $user
     * @param string $title
     * @param array $customData
     * @return Page
     */
    protected function createTitledPage(?User $user, string $title, array $customData = []): Page
    {
        $page = $this->createPage(
            $user,
            array_merge(['category' => PageCategory::PAGE->value, 'disabled' => false], $customData),
        );
        $slug = strtolower((string) preg_replace('/[^a-z]+/i', '-', $title));
        foreach (['fr' => '', 'en' => ' en', 'es' => ' es'] as $locale => $suffix) {
            $this->createPageTranslation($page, [
                'locale' => $locale,
                'titre' => $title . $suffix,
                'url' => $slug . ($suffix === '' ? '' : '-' . $locale),
            ]);
        }
        return $page;
    }

    /**
     * En-têtes d'une session back-office d'un nouveau contributeur
     * @param User|null $user rempli avec le contributeur créé
     * @return array<string, string>
     */
    protected function contributorHeaders(?User &$user = null): array
    {
        $user = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        return $this->adminSessionHeaders($user);
    }

    /**
     * En-têtes d'une session back-office d'un nouvel administrateur
     * @param User|null $user rempli avec l'administrateur créé
     * @return array<string, string>
     */
    protected function adminHeaders(?User &$user = null): array
    {
        $user = $this->createUserAdmin(['disabled' => false, 'anonymous' => false]);
        return $this->adminSessionHeaders($user);
    }

    /**
     * Identifiants des pages d'une collection
     * @param string $path
     * @param array $headers
     * @return int[]
     */
    protected function ids(string $path, array $headers): array
    {
        $response = $this->requestV2('GET', $path, headers: $headers);
        $this->assertEquals(200, $response->getStatusCode(), $path);
        return array_column($this->decode($response)['member'], 'id');
    }

    /**
     * Active ou désactive la validation des pages
     * @param bool $active
     * @return void
     */
    protected function setPageValidation(bool $active): void
    {
        $this->container
            ->get(OptionSystemService::class)
            ->saveValueByKee(OptionSystem::OS_PAGE_VALIDATION->value, $active ? '1' : '0');
    }

    /**
     * Corps de création valide : titre « $title » et slug tiré du titre dans chaque langue, un bloc texte
     * @param string $title
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    protected function pageBody(string $title, array $overrides = []): array
    {
        $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $title));
        $translations = [];
        foreach (['fr', 'en', 'es'] as $locale) {
            $translations[] = ['locale' => $locale, 'title' => $title . ' ' . $locale, 'slug' => $slug . '-' . $locale];
        }
        return array_merge(
            [
                'category' => 'page',
                'render' => 'one_block',
                'translations' => $translations,
                'blocks' => [
                    [
                        'slot' => 1,
                        'type' => 'text',
                        'content' => ['translations' => [['locale' => 'fr', 'text' => '# ' . $title]]],
                    ],
                ],
            ],
            $overrides,
        );
    }

    /**
     * Entrées du journal du module Pages : action, ressource, identifiant, libellé
     * @return list<array{0: string, 1: string, 2: ?string, 3: ?string}>
     */
    protected function logs(): array
    {
        return array_map(
            fn(ActionLog $log) => [$log->getAction(), $log->getResource(), $log->getResourceId(), $log->getLabel()],
            $this->em->getRepository(ActionLog::class)->findBy(['module' => 'page'], ['id' => 'ASC']),
        );
    }

    /**
     * Rechargement depuis la base, sans le cache de l'EntityManager
     * @template T of object
     * @param class-string<T> $class
     * @param int|null $id
     * @return T|null
     */
    protected function reload(string $class, ?int $id): ?object
    {
        $this->em->clear();
        return $this->em->getRepository($class)->find($id);
    }

    /**
     * Nombre de notifications de l'utilisateur $userId dont le titre correspond à la notification $name
     * @param int|null $userId
     * @param string $name
     * @return int
     */
    protected function countNotifications(?int $userId, string $name): int
    {
        return $this->em
            ->getRepository(Notification::class)
            ->count(['user' => $userId, 'title' => 'notification.msg.' . $name . '.title']);
    }
}
