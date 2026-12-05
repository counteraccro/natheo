<?php

declare(strict_types=1);
/**
 * Brouillon des pages publiées : copie de travail de la page avec le contenu du brouillon, pour la prévisualisation
 * @author Gourdon Aymeric
 * @version 2.0
 */

namespace App\Service\Admin\Content\Page;

use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Service\Admin\AppAdminService;
use App\Service\Api\Admin\Content\Page\PageContentWriter;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Service\Attribute\Required;

class PageDraftService extends AppAdminService
{
    private PageContentWriter $contentWriter;

    /**
     * @param PageContentWriter $contentWriter
     * @return void
     */
    #[Required]
    public function setContentWriter(PageContentWriter $contentWriter): void
    {
        $this->contentWriter = $contentWriter;
    }

    /**
     * Retourne le brouillon de la page, null si elle n'en a pas
     * @param Page $page
     * @return PageDraft|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getDraft(Page $page): ?PageDraft
    {
        if ($page->getId() === null) {
            return null;
        }
        return $this->getRepository(PageDraft::class)->findOneBy(['page' => $page]);
    }

    /**
     * Retire la copie de travail des menus (côté inverse) pour qu'elle ne soit jamais enregistrée
     * @param Page $copy
     * @return void
     */
    public function releaseWorkingCopy(Page $copy): void
    {
        foreach ($copy->getMenus() as $menu) {
            $menu->getPages()->removeElement($copy);
        }
    }

    /**
     * Copie de travail de la page avec le contenu $content au format de l'API d'administration, à libérer avec
     * releaseWorkingCopy()
     * @param Page $page
     * @param array<string, mixed> $content
     * @return Page
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function createDraftCopy(Page $page, array $content): Page
    {
        $copy = clone $page;
        $this->contentWriter->apply($copy, $content);
        return $copy;
    }

    /**
     * Retourne la page telle qu'elle sera une fois son brouillon publié, ou null si elle n'a pas de brouillon.
     * La copie doit être libérée avec releaseWorkingCopy() après usage
     * @param Page $page
     * @return Page|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPreviewPage(Page $page): ?Page
    {
        $draft = $this->getDraft($page);
        if ($draft === null) {
            return null;
        }
        return $this->createDraftCopy($page, $draft->getData());
    }
}
