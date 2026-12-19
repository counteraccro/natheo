<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 3.0
 * Libellés des statuts et des catégories de page, pages proposées par le lien interne de l'éditeur Markdown
 */

namespace App\Service\Admin\Content\Page;

use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageTranslation;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Service\Admin\AppAdminService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class PageService extends AppAdminService
{
    /**
     * Retourne le status sous forme d'un label traduit
     * @param int $status
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getStatusStr(int $status): string
    {
        $translator = $this->getTranslator();

        return match ($status) {
            PageStatus::DRAFT->value => $translator->trans('page.status.draft', domain: 'page'),
            PageStatus::PUBLISH->value => $translator->trans('page.status.publish', domain: 'page'),
            PageStatus::ARCHIVED->value => $translator->trans('page.status.archived', domain: 'page'),
            default => $translator->trans('page.status.unknown', domain: 'page'),
        };
    }

    /**
     * Retourne la liste des catégories
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getAllCategories(): array
    {
        $translator = $this->getTranslator();
        return [
            PageCategory::PAGE->value => $translator->trans('page.category.page', domain: 'page'),
            PageCategory::PROJET->value => $translator->trans('page.category.project', domain: 'page'),
            PageCategory::ARTICLE->value => $translator->trans('page.category.article', domain: 'page'),
            PageCategory::BLOG->value => $translator->trans('page.category.blog', domain: 'page'),
            PageCategory::EVENEMENT->value => $translator->trans('page.category.event', domain: 'page'),
            PageCategory::NEWS->value => $translator->trans('page.category.news', domain: 'page'),
            PageCategory::EVOLUTION->value => $translator->trans('page.category.evolution', domain: 'page'),
            PageCategory::DOCUMENTATION->value => $translator->trans('page.category.documentation', domain: 'page'),
            PageCategory::FAQ->value => $translator->trans('page.category.faq', domain: 'page'),
        ];
    }

    /**
     * Retourne une catégorie en fonction de son id
     * @param int $id
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCategoryById(int $id): string
    {
        $categories = $this->getAllCategories();
        if (isset($categories[$id])) {
            return $categories[$id];
        }
        return '';
    }

    /**
     * Retourne une liste formatée de page pour les liens externes
     * @param string $locale
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getFormatedListePageForInternalLink(string $locale): array
    {
        $listePages = $this->findBy(Page::class, ['disabled' => false, 'status' => PageStatus::PUBLISH->value]);

        $return = [];
        foreach ($listePages as $page) {
            /** @var Page $page */
            $pageTranslation = $page
                ->getPageTranslations()
                ->filter(fn(PageTranslation $translation) => $translation->getLocale() === $locale)
                ->first();
            if (!($pageTranslation instanceof PageTranslation)) {
                continue;
            }
            $return[$page->getId()] = [
                'id' => $page->getId(),
                'title' => $pageTranslation->getTitre(),
            ];
        }
        return $return;
    }
}
