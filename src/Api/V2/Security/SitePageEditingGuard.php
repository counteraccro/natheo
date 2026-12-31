<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Limite l'édition d'une page par une session du site public à son contenu : ni menus, ni état, ni nouvelle page
 */

namespace App\Api\V2\Security;

use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Input\Admin\Content\Page\UpdatePageInput;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Page\Page;
use App\Service\Api\Admin\Content\Page\ApiAdminPageDraftService;
use App\Service\Api\Admin\Content\Page\ApiAdminPageService;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class SitePageEditingGuard
{
    public function __construct(
        private CurrentUserResolver $currentUserResolver,
        private ApiAdminPageService $pageService,
        private ApiAdminPageDraftService $draftService,
        private TranslatorInterface $translator,
    ) {}

    /**
     * Les menus déjà enregistrés, renvoyés sans changement, sont acceptés
     * @param Page $page
     * @param array<string, mixed> $content contenu envoyé, au format de PageContentWriter
     * @return void
     * @throws ForbiddenException
     */
    public function denyMenuChange(Page $page, array $content): void
    {
        if (!$this->currentUserResolver->isSiteSession()) {
            return;
        }
        $pageMenus = array_map(fn(Menu $menu) => (int) $menu->getId(), $page->getMenus()->toArray());
        $draft = $this->draftService->find($page);
        // Un menu supprimé depuis l'enregistrement du brouillon n'est plus lu par le formulaire
        $current =
            $draft === null
                ? $pageMenus
                : array_keys($this->pageService->findMenus($draft->getData()['menus'] ?? $pageMenus));
        // Un contenu sans menus reprend ceux de la page
        $sent = array_unique($content['menus'] ?? $pageMenus);
        if (array_diff($sent, $current) !== [] || array_diff($current, $sent) !== []) {
            throw new ForbiddenException($this->translator->trans('page.error.menus_locked', domain: 'page'));
        }
    }

    /**
     * Archivage, activation, désactivation et choix de la landing page
     * @param UpdatePageInput $input
     * @return void
     * @throws ForbiddenException
     */
    public function denyStateChange(UpdatePageInput $input): void
    {
        $changed = $input->status !== null || $input->disabled !== null || $input->landingPage !== null;
        if ($changed && $this->currentUserResolver->isSiteSession()) {
            throw new ForbiddenException($this->translator->trans('page.error.state_locked', domain: 'page'));
        }
    }

    /**
     * Sauvegarde automatique d'une page pas encore créée
     * @return void
     * @throws ForbiddenException
     */
    public function denyNewPage(): void
    {
        if ($this->currentUserResolver->isSiteSession()) {
            throw new ForbiddenException($this->translator->trans('page.error.creation_locked', domain: 'page'));
        }
    }
}
