<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des tests de l'API d'administration des menus
 */

namespace App\Tests\Api\V2\Admin\Content\Menu;

use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Menu\MenuElement;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Menu\MenuLinkTarget;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Service\Admin\System\OptionSystemService;
use App\Tests\Api\V2\AppApiV2TestCase;

abstract class AdminMenuTestCase extends AppApiV2TestCase
{
    /**
     * Menu actif du haut de page, sans défaut, sauf valeurs de $customData
     * @param User|null $user auteur, aucun si null
     * @param string $name
     * @param array $customData
     * @return Menu
     */
    protected function createNamedMenu(?User $user, string $name, array $customData = []): Menu
    {
        $menu = $this->createMenu(
            null,
            array_merge(
                [
                    'name' => $name,
                    'position' => MenuPosition::POSITION_HEADER->value,
                    'type' => MenuType::HEADER_MENU_DEROULANT->value,
                    'defaultMenu' => false,
                    'disabled' => false,
                ],
                $customData,
            ),
        );
        $menu->setUser($user);
        $this->persistAndFlush($menu);
        return $menu;
    }

    /**
     * Élément actif libellé « $label » en français, « $label en » et « $label es » ailleurs ; lien externe
     * « /$label » sans page
     * @param Menu $menu
     * @param string $label
     * @param int $position
     * @param MenuElement|null $parent
     * @param Page|null $page
     * @param bool $disabled
     * @return MenuElement
     */
    protected function createLabelledElement(
        Menu $menu,
        string $label,
        int $position,
        ?MenuElement $parent = null,
        ?Page $page = null,
        bool $disabled = false,
    ): MenuElement {
        $element = $this->createMenuElement($menu, $parent, $page, [
            'renderOrder' => $position,
            'disabled' => $disabled,
            'linkTarget' => MenuLinkTarget::LINK_TARGET_SELF->value,
        ]);
        foreach (['fr', 'en', 'es'] as $locale) {
            $this->createMenuElementTranslation($element, [
                'locale' => $locale,
                'textLink' => $locale === 'fr' ? $label : $label . ' ' . $locale,
                'externalLink' => $page === null ? '/' . strtolower($label) : '',
            ]);
        }
        return $element;
    }

    /**
     * Page traduite dans les trois langues : « $title » en français, « $title en » et « $title es » ailleurs
     * @param User|null $user
     * @param string $title
     * @param array $customData
     * @return Page
     */
    protected function createTitledPage(?User $user, string $title, array $customData = []): Page
    {
        $page = $this->createPage(
            $user,
            array_merge(
                ['category' => PageCategory::PAGE->value, 'status' => PageStatus::PUBLISH->value, 'disabled' => false],
                $customData,
            ),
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
     * Traductions d'un élément envoyées à l'API : libellé « $label » en français, suffixé ailleurs, même lien dans
     * chaque langue
     * @param string $label
     * @param string $url
     * @return array<int, array{locale: string, label: string, url: string}>
     */
    protected function elementTranslations(string $label, string $url): array
    {
        return [
            ['locale' => 'fr', 'label' => $label, 'url' => $url],
            ['locale' => 'en', 'label' => $label . ' en', 'url' => $url],
            ['locale' => 'es', 'label' => $label . ' es', 'url' => $url],
        ];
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
     * @param User|null $user
     * @return array<string, string>
     */
    protected function adminHeaders(?User &$user = null): array
    {
        $user = $this->createUserAdmin(['disabled' => false, 'anonymous' => false]);
        return $this->adminSessionHeaders($user);
    }

    /**
     * @param bool $allow
     * @return void
     */
    protected function setAllowDelete(bool $allow): void
    {
        $this->container
            ->get(OptionSystemService::class)
            ->saveValueByKee(OptionSystem::OS_ALLOW_DELETE_DATA->value, $allow ? '1' : '0');
    }

    /**
     * Actions du journal du module, de la plus ancienne à la plus récente
     * @return array<int, array{0: string|null, 1: string|null, 2: string|null, 3: string|null}>
     */
    protected function logs(): array
    {
        return array_map(
            fn(ActionLog $log) => [$log->getAction(), $log->getResource(), $log->getResourceId(), $log->getLabel()],
            $this->em->getRepository(ActionLog::class)->findBy(['module' => 'menu'], ['id' => 'ASC']),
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
}
