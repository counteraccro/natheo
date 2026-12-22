<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 3.1
 * Libellés des statuts et des catégories de page, pages proposées par le lien interne de l'éditeur Markdown
 */

namespace App\Service\Admin\Content\Page;

use App\Entity\Admin\Content\Page\Page;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Service\Admin\AppAdminService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class PageService extends AppAdminService
{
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
}
