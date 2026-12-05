<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture des pages par l'API d'administration
 */

namespace App\Service\Api\Admin\Content\Page;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Comment\Comment;
use App\Entity\Admin\Content\Faq\Faq;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Entity\Admin\Content\Page\PageTranslation;
use App\Entity\Admin\Content\Tag\Tag;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Enum\Admin\System\User\Role;
use App\Repository\Admin\Content\Faq\FaqRepository;
use App\Repository\Admin\Content\Menu\MenuRepository;
use App\Repository\Admin\Content\Page\PageRepository;
use App\Repository\Admin\Content\Page\PageTranslationRepository;
use App\Repository\Admin\Content\Tag\TagRepository;
use App\Service\Api\AppApiService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminPageService extends AppApiService
{
    /**
     * @param int $id
     * @return Page|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): ?Page
    {
        /** @var Page|null $page */
        $page = $this->getRepository(Page::class)->find($id);
        return $page;
    }

    /**
     * Page de la collection d'administration dans la langue de contenu (voir PageRepository::getAdminCollection())
     * @param AdminCollectionQuery $query
     * @param PageStatus|null $status
     * @param PageValidationStatus|null $validation
     * @param string|null $slug slug exact dans la langue de contenu
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCollection(
        AdminCollectionQuery $query,
        ?PageStatus $status = null,
        ?PageValidationStatus $validation = null,
        ?string $slug = null,
    ): Paginator {
        /** @var PageRepository $repository */
        $repository = $this->getRepository(Page::class);
        return $repository->getAdminCollection(
            $query,
            $this->getContentLocale(),
            $this->getDefaultLocale(),
            $status,
            $validation,
            $slug,
        );
    }

    /**
     * Titre et slug par langue des pages $ids, indexés par page puis par langue
     * @param int[] $ids
     * @return array<int, array<string, array{title: string, slug: string}>>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getTranslations(array $ids): array
    {
        /** @var PageTranslationRepository $repository */
        $repository = $this->getRepository(PageTranslation::class);
        return $repository->findTitlesByPages($ids);
    }

    /**
     * Menus affichés par les pages $ids, indexés par page
     * @param int[] $ids
     * @return array<int, list<array{id: int, name: string, position: int}>>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getMenus(array $ids): array
    {
        /** @var MenuRepository $repository */
        $repository = $this->getRepository(Menu::class);
        $menus = [];
        foreach ($repository->findSummariesByPages($ids) as $row) {
            $menus[(int) $row['pageId']][] = [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'position' => (int) $row['position'],
            ];
        }
        return $menus;
    }

    /**
     * Tags des pages $ids, libellé dans la langue de contenu, indexés par page
     * @param int[] $ids
     * @return array<int, list<array{id: int, label: string, color: string, disabled: bool}>>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getTags(array $ids): array
    {
        /** @var TagRepository $repository */
        $repository = $this->getRepository(Tag::class);
        $tags = [];
        foreach (
            $repository->findSummariesByPages($ids, $this->getContentLocale(), $this->getDefaultLocale())
            as $row
        ) {
            $tags[(int) $row['pageId']][] = [
                'id' => (int) $row['id'],
                'label' => (string) $row['label'],
                'color' => (string) $row['color'],
                'disabled' => (bool) $row['disabled'],
            ];
        }
        return $tags;
    }

    /**
     * Titre dans la langue de contenu et état des FAQ affichées par les blocs de $page, indexés par id
     * @param Page $page
     * @return array<int, array{id: int, title: string, disabled: bool}>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getBlockFaqs(Page $page): array
    {
        $ids = [];
        foreach ($page->getPageContents() as $content) {
            if ($content->getType() === PageContentType::FAQ->value && $content->getTypeId() !== null) {
                $ids[] = $content->getTypeId();
            }
        }
        /** @var FaqRepository $repository */
        $repository = $this->getRepository(Faq::class);
        $faqs = [];
        foreach (
            $repository->findTitlesByIds(array_unique($ids), $this->getContentLocale(), $this->getDefaultLocale())
            as $id => $row
        ) {
            $faqs[$id] = ['id' => (int) $id, 'title' => (string) $row['title'], 'disabled' => (bool) $row['disabled']];
        }
        return $faqs;
    }

    /**
     * Nombre de commentaires de la page, tous statuts confondus
     * @param Page $page
     * @return int
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function countComments(Page $page): int
    {
        return $this->getRepository(Comment::class)->count(['page' => $page]);
    }

    /**
     * True si la page a un brouillon en cours
     * @param Page $page
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function hasDraft(Page $page): bool
    {
        return $this->getRepository(PageDraft::class)->count(['page' => $page]) > 0;
    }

    /**
     * Actions de publication permises à l'utilisateur courant sur $page
     * @param Page $page
     * @param bool $canEdit droit EDIT de l'utilisateur sur la page
     * @return array{publish: bool, submit: bool, validate: bool}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPublicationRights(Page $page, bool $canEdit): array
    {
        $validation = $this->getOptionSystemService()->isPageValidationActive();
        $admin = $this->getSecurity()->isGranted(Role::ADMIN->value);
        $archived = $page->getStatus() === PageStatus::ARCHIVED->value;
        $pending = $page->getValidationStatus() === PageValidationStatus::PENDING->value;
        return [
            'publish' => $canEdit && !$archived && (!$validation || $admin),
            'submit' => $canEdit && !$archived && $validation && !$admin && !$pending,
            'validate' => $validation && $admin && $pending && !$archived,
        ];
    }

    /**
     * Adresses de la page sur le site public, sans l'hôte, une par traduction dans l'ordre des langues du site
     * @param Page $page
     * @return list<array{locale: string, url: ?string, preview: string}>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getLinks(Page $page): array
    {
        $category = PageCategory::tryFrom((int) $page->getCategory())?->getSlug() ?? '';
        $links = [];
        foreach ($this->getLocales() as $locale) {
            $translation = $page->getPageTranslationByLocale($locale);
            if ($translation === null || $translation->getLocale() !== $locale) {
                continue;
            }
            $parameters = ['locale' => $locale, 'category' => $category, 'slug' => $translation->getUrl()];
            $url = $this->getRouter()->generate('front_index_2', $parameters);
            $links[] = [
                'locale' => $locale,
                'url' => $page->isPublished() ? $url : null,
                'preview' => $this->getRouter()->generate('front_index_2', [...$parameters, 'preview' => 1]),
            ];
        }
        return $links;
    }
}
