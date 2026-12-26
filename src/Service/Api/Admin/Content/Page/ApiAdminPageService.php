<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Pages dans l'API d'administration : lecture, création, modification, archivage et suppression
 */

namespace App\Service\Api\Admin\Content\Page;

use App\Api\V2\Exception\ConflictException;
use App\Entity\Admin\Content\Menu\MenuElement;
use App\Entity\Admin\Content\Page\PageRevision;
use App\Entity\Admin\Content\Page\PageStatistique;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Comment\CommentStatus;
use App\Enum\Admin\Content\Page\PageRender;
use App\Enum\Admin\Content\Page\PageStatistics;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\System\User\PersonalData;
use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Comment\Comment;
use App\Entity\Admin\Content\Carousel\Carousel;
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
use App\Repository\Admin\Content\Carousel\CarouselRepository;
use App\Repository\Admin\Content\Faq\FaqRepository;
use App\Repository\Admin\Content\Menu\MenuRepository;
use App\Repository\Admin\Content\Page\PageRepository;
use App\Repository\Admin\Content\Page\PageRevisionRepository;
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
        $ids = $this->getBlockTypeIds($page, PageContentType::FAQ);
        /** @var FaqRepository $repository */
        $repository = $this->getRepository(Faq::class);
        $faqs = [];
        foreach (
            $repository->findTitlesByIds($ids, $this->getContentLocale(), $this->getDefaultLocale())
            as $id => $row
        ) {
            $faqs[$id] = ['id' => (int) $id, 'title' => (string) $row['title'], 'disabled' => (bool) $row['disabled']];
        }
        return $faqs;
    }

    /**
     * Titre dans la langue de contenu, état, format et nombres d'images des carrousels affichés par les blocs de $page,
     * indexés par id
     * @param Page $page
     * @return array<int, array{id: int, title: string, disabled: bool, format: string, imageCount: int,
     *   visibleImageCount: int}>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getBlockCarousels(Page $page): array
    {
        /** @var CarouselRepository $repository */
        $repository = $this->getRepository(Carousel::class);
        return array_map(
            fn(array $row) => [
                'id' => (int) $row['id'],
                'title' => (string) $row['title'],
                'disabled' => (bool) $row['disabled'],
                'format' => $row['format']->getSlug(),
                'imageCount' => (int) $row['imageCount'],
                'visibleImageCount' => (int) $row['visibleImageCount'],
            ],
            $repository->findSummariesByIds(
                $this->getBlockTypeIds($page, PageContentType::CAROUSEL),
                $this->getContentLocale(),
                $this->getDefaultLocale(),
            ),
        );
    }

    /**
     * Identifiants des contenus affichés par les blocs d'un type
     * @param Page $page
     * @param PageContentType $type
     * @return int[]
     */
    private function getBlockTypeIds(Page $page, PageContentType $type): array
    {
        $ids = [];
        foreach ($page->getPageContents() as $content) {
            if ($content->getType() === $type->value && $content->getTypeId() !== null) {
                $ids[] = $content->getTypeId();
            }
        }
        return array_values(array_unique($ids));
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
        $validation = $this->getSystemOptions()->bool(SystemOption::PAGE_VALIDATION);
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

    /**
     * Vrai si une autre page que $excludePageId utilise $slug dans $locale, sans tenir compte de la casse
     * @param string $slug
     * @param string $locale
     * @param int|null $excludePageId
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isSlugUsed(string $slug, string $locale, ?int $excludePageId = null): bool
    {
        /** @var PageTranslationRepository $repository */
        $repository = $this->getRepository(PageTranslation::class);
        return $repository->isSlugUsed($slug, $locale, $excludePageId);
    }

    /**
     * Menus $ids indexés par id
     * @param int[] $ids
     * @return array<int, Menu>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findMenus(array $ids): array
    {
        $menus = [];
        foreach ($ids === [] ? [] : $this->getRepository(Menu::class)->findBy(['id' => $ids]) as $menu) {
            $menus[(int) $menu->getId()] = $menu;
        }
        return $menus;
    }

    /**
     * Crée une page en brouillon, auteur et copyright préremplis quand ils sont vides
     * @param User $user auteur de la page
     * @param array<string, mixed> $content contenu au format de PageContentWriter
     * @return Page
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function create(User $user, array $content): Page
    {
        $page = $this->newPage($user);
        foreach (PageStatistics::cases() as $statistic) {
            $page->addPageStatistique((new PageStatistique())->setKey($statistic->value)->setValue('0'));
        }

        $writer = $this->getPageContentWriter();
        $writer->apply($page, $content);
        $writer->fillDefaultMetas(
            $page,
            PersonalData::nameOf($user),
            $this->getSystemOptions()->string(SystemOption::SITE_NAME) . ' ' . date('Y'),
        );
        $this->save($page);

        /** @var PageRevisionRepository $revisions */
        $revisions = $this->getRepository(PageRevision::class);
        $revisions->adopt($user, $page);
        return $page;
    }

    /**
     * Page en brouillon non enregistrée, avec les valeurs par défaut d'une création
     * @param User|null $user auteur
     * @return Page
     */
    public function newPage(?User $user): Page
    {
        return (new Page())
            ->setUser($user)
            ->setStatus(PageStatus::DRAFT->value)
            ->setDisabled(false)
            ->setLandingPage(false)
            ->setIsOpenComment(true)
            ->setRuleComment(CommentStatus::WAIT_VALIDATION->value)
            ->setCategory(PageCategory::PAGE->value)
            ->setRender(PageRender::ONE_BLOCK->value);
    }

    /**
     * Modifie une page : contenu d'une page jamais publiée, état, landing page, archivage
     * @param Page $page
     * @param array<string, mixed> $content contenu au format de PageContentWriter
     * @param bool|null $disabled
     * @param bool $landingPage la page devient la landing page
     * @param bool $archive
     * @return Page|null ancienne landing page qui a perdu ce statut
     * @throws ConflictException quand l'état de la page refuse la modification
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function update(Page $page, array $content, ?bool $disabled, bool $landingPage, bool $archive): ?Page
    {
        $this->checkUpdate($page, $content, $disabled, $landingPage, $archive);

        $previousLanding = null;
        if ($landingPage && !$page->isLandingPage()) {
            /** @var Page|null $previousLanding */
            $previousLanding = $this->getRepository(Page::class)->findOneBy(['landingPage' => true]);
        }

        $entityManager = $this->getEntityManager();
        $entityManager->wrapInTransaction(function () use (
            $entityManager,
            $page,
            $content,
            $disabled,
            $landingPage,
            $archive,
            $previousLanding,
        ) {
            $this->getPageContentWriter()->apply($page, $content);
            if ($disabled !== null) {
                $page->setDisabled($disabled);
            }
            if ($landingPage) {
                $previousLanding?->setLandingPage(false);
                $page->setLandingPage(true);
            }
            if ($archive) {
                $this->archive($page);
            }
            $page->setUpdateAt(new \DateTimeImmutable());
            $entityManager->flush();
        });
        return $previousLanding !== null && $previousLanding->getId() !== $page->getId() ? $previousLanding : null;
    }

    /**
     * Supprime une page avec ses commentaires
     * @param Page $page
     * @return void
     * @throws ConflictException pour la landing page et une page vers laquelle mène un élément de menu
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function delete(Page $page): void
    {
        $translator = $this->getTranslator();
        if ($page->isLandingPage()) {
            throw new ConflictException($translator->trans('page.error.landing.delete', domain: 'page'));
        }
        $elements = $this->getRepository(MenuElement::class)->count(['page' => $page]);
        if ($elements > 0) {
            throw new ConflictException($translator->trans('page.error.used_by_menu', ['count' => $elements], 'page'));
        }
        $this->getEntityManager()->remove($page);
        $this->getEntityManager()->flush();
    }

    /**
     * Refuse la modification d'une page archivée, ou en attente d'une validation que l'utilisateur courant ne peut
     * pas donner
     * @param Page $page
     * @return void
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function checkEditable(Page $page): void
    {
        $error = match (true) {
            $page->getStatus() === PageStatus::ARCHIVED->value => 'page.error.archived',
            $page->getValidationStatus() === PageValidationStatus::PENDING->value &&
                !$this->getSecurity()->isGranted(Role::ADMIN->value)
                => 'page.error.validation_pending',
            default => null,
        };
        if ($error !== null) {
            throw new ConflictException($this->getTranslator()->trans($error, domain: 'page'));
        }
    }

    /**
     * Règles d'état d'une modification
     * @param Page $page
     * @param array<string, mixed> $content
     * @param bool|null $disabled
     * @param bool $landingPage
     * @param bool $archive
     * @return void
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function checkUpdate(Page $page, array $content, ?bool $disabled, bool $landingPage, bool $archive): void
    {
        $this->checkEditable($page);
        $translator = $this->getTranslator();
        $error = match (true) {
            $content !== [] && $page->getStatus() === PageStatus::PUBLISH->value => 'page.error.use_draft',
            $disabled === true && $page->isLandingPage() && !$page->isDisabled() => 'page.error.landing.disabled',
            $landingPage && (!$page->isPublished() || ($disabled ?? (bool) $page->isDisabled()))
                => 'page.error.landing.not_publish',
            $archive && $page->isLandingPage() => 'page.error.landing.archive',
            default => null,
        };
        if ($error !== null) {
            throw new ConflictException($translator->trans($error, domain: 'page'));
        }
    }

    /**
     * Archive la page : brouillon et soumission en cours supprimés
     * @param Page $page
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function archive(Page $page): void
    {
        $page
            ->setStatus(PageStatus::ARCHIVED->value)
            ->setValidationStatus(PageValidationStatus::NONE->value)
            ->setValidationUser(null)
            ->setValidationAt(null)
            ->setValidationComment(null);
        $draft = $this->getRepository(PageDraft::class)->findOneBy(['page' => $page]);
        if ($draft !== null) {
            $this->getEntityManager()->remove($draft);
        }
    }
}
