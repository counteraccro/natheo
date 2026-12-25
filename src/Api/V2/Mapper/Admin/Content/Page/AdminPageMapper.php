<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'une page en ressource AdminPage
 */

namespace App\Api\V2\Mapper\Admin\Content\Page;

use App\Api\V2\Output\Admin\Content\Page\AdminPageBlock;
use App\Api\V2\Output\Admin\Content\Page\AdminPageBlockText;
use App\Api\V2\Output\Admin\Content\Page\AdminPageCan;
use App\Api\V2\Output\Admin\Content\Page\AdminPageComments;
use App\Api\V2\Output\Admin\Content\Page\AdminPageCarousel;
use App\Api\V2\Output\Admin\Content\Page\AdminPageCarouselBlock;
use App\Api\V2\Output\Admin\Content\Page\AdminPageFaq;
use App\Api\V2\Output\Admin\Content\Page\AdminPageFaqBlock;
use App\Api\V2\Output\Admin\Content\Page\AdminPageLink;
use App\Api\V2\Output\Admin\Content\Page\AdminPageListingBlock;
use App\Api\V2\Output\Admin\Content\Page\AdminPageMenu;
use App\Api\V2\Output\Admin\Content\Page\AdminPageMetas;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTag;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTextBlock;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTranslation;
use App\Api\V2\Output\Admin\Content\Page\AdminPageValidationState;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageContent;
use App\Enum\Admin\Comment\CommentStatus;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Enum\Admin\Content\Page\PageMeta;
use App\Enum\Admin\Content\Page\PageRender;
use App\Enum\Admin\Content\Page\PageStatistics;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;

final readonly class AdminPageMapper
{
    /**
     * @param string[] $locales langues du site
     */
    public function __construct(private array $locales) {}

    /**
     * Ressource d'une collection, champs lus par la requête de la collection et ses lectures groupées
     * @param Page $page
     * @param array{title: ?string, authorId: ?int, authorLogin: ?string, validatorId: ?int, validatorLogin: ?string,
     *   readCount: int|string, commentCount: int, draftCount: int} $row
     * @param array<string, array{title: string, slug: string}> $translations titre et slug par langue
     * @param array<int, array{id: int, name: string, position: int}> $menus menus affichés par la page
     * @param list<array{id: int, label: string, color: string, disabled: bool}> $tags
     * @param Permissions $permissions
     * @param string|null $menuLock slug de MenuPageLock
     * @return AdminPage
     */
    public function mapSummary(
        Page $page,
        array $row,
        array $translations,
        array $menus,
        array $tags,
        Permissions $permissions,
        ?string $menuLock,
    ): AdminPage {
        $resource = $this->mapState($page, $translations, $menus, $tags, $permissions, $menuLock);
        $resource->title = (string) $row['title'];
        $resource->author =
            $row['authorId'] === null ? null : new AdminAuthor((int) $row['authorId'], (string) $row['authorLogin']);
        $resource->validation = $this->validationOf(
            $page,
            $row['validatorId'] === null
                ? null
                : new AdminAuthor((int) $row['validatorId'], (string) $row['validatorLogin']),
        );
        $resource->createdAt = $page->getCreatedAt()?->format(\DateTimeInterface::ATOM);
        $resource->readCount = (int) $row['readCount'];
        $resource->commentCount = (int) $row['commentCount'];
        $resource->hasDraft = (int) $row['draftCount'] > 0;
        return $resource;
    }

    /**
     * Ressource complète d'une page
     * @param Page $page
     * @param string $title titre dans la langue de contenu
     * @param array<int, array{id: int, name: string, position: int}> $menus menus affichés par la page
     * @param list<array{id: int, label: string, color: string, disabled: bool}> $tags
     * @param array<int, array{id: int, title: string, disabled: bool}> $faqs FAQ des blocs, indexées par id
     * @param array<int, array{id: int, title: string, disabled: bool, format: string, imageCount: int,
     *   visibleImageCount: int}> $carousels
     *   carrousels des blocs, indexés par id
     * @param array{count: int, draft: bool} $state nombre de commentaires et brouillon en cours
     * @param Permissions $permissions
     * @param string|null $menuLock slug de MenuPageLock
     * @param array{publish: bool, submit: bool, validate: bool} $can
     * @param list<array{locale: string, url: ?string, preview: string}> $links
     * @return AdminPage
     */
    public function map(
        Page $page,
        string $title,
        array $menus,
        array $tags,
        array $faqs,
        array $carousels,
        array $state,
        Permissions $permissions,
        ?string $menuLock,
        array $can,
        array $links,
    ): AdminPage {
        $translations = [];
        foreach ($page->getPageTranslations() as $translation) {
            $translations[(string) $translation->getLocale()] = [
                'title' => (string) $translation->getTitre(),
                'slug' => (string) $translation->getUrl(),
            ];
        }

        $resource = $this->mapState($page, $translations, $menus, $tags, $permissions, $menuLock);
        $resource->title = $title;
        $resource->translations = array_map(
            fn(AdminPageTranslation $translation) => new AdminPageTranslation(
                $translation->locale,
                $translation->title,
                $translation->slug,
                $this->metasOf($page, $translation->locale),
            ),
            $resource->translations,
        );
        $resource->render = PageRender::tryFrom((int) $page->getRender())?->getSlug() ?? '';
        $resource->headerImage = $page->getHeaderImg() ?: null;
        $resource->comments = new AdminPageComments(
            (bool) $page->isOpenComment(),
            CommentStatus::tryFrom((int) $page->getRuleComment())?->getSlug() ?? '',
        );
        $resource->blocks = $this->blocksOf($page, $faqs, $carousels);
        $validator = $page->getValidationUser();
        $resource->validation = $this->validationOf(
            $page,
            $validator === null ? null : new AdminAuthor((int) $validator->getId(), (string) $validator->getLogin()),
        );
        $user = $page->getUser();
        $resource->author = $user === null ? null : new AdminAuthor((int) $user->getId(), (string) $user->getLogin());
        $resource->createdAt = $page->getCreatedAt()?->format(\DateTimeInterface::ATOM);
        $resource->readCount = (int) $page->getPageStatistiqueByKey(PageStatistics::NB_READ->value)?->getValue();
        $resource->commentCount = $state['count'];
        $resource->hasDraft = $state['draft'];
        $resource->can = new AdminPageCan($can['publish'], $can['submit'], $can['validate']);
        $resource->links = array_map(
            fn(array $link) => new AdminPageLink($link['locale'], $link['url'], $link['preview']),
            $links,
        );
        return $resource;
    }

    /**
     * Titre de la page dans la langue de contenu, à défaut dans la langue par défaut du site
     * @param array<string, array{title: string, slug: string}> $translations titre et slug par langue
     * @param string $locale langue de contenu
     * @param string $defaultLocale langue par défaut du site
     * @return string
     */
    public static function titleOf(array $translations, string $locale, string $defaultLocale): string
    {
        return $translations[$locale]['title'] ?? ($translations[$defaultLocale]['title'] ?? '');
    }

    /**
     * Traductions de la page dans l'ordre des langues du site, une langue sans traduction étant absente
     * @param string[] $locales langues du site
     * @param array<string, array{title: string, slug: string}> $translations titre et slug par langue
     * @return AdminPageTranslation[]
     */
    public static function translationsOf(array $locales, array $translations): array
    {
        $outputs = [];
        foreach ($locales as $locale) {
            if (isset($translations[$locale])) {
                $outputs[] = new AdminPageTranslation(
                    $locale,
                    $translations[$locale]['title'],
                    $translations[$locale]['slug'],
                );
            }
        }
        return $outputs;
    }

    /**
     * Champs communs au résumé et à la ressource complète
     * @param Page $page
     * @param array<string, array{title: string, slug: string}> $translations
     * @param array<int, array{id: int, name: string, position: int}> $menus
     * @param list<array{id: int, label: string, color: string, disabled: bool}> $tags
     * @param Permissions $permissions
     * @param string|null $menuLock
     * @return AdminPage
     */
    private function mapState(
        Page $page,
        array $translations,
        array $menus,
        array $tags,
        Permissions $permissions,
        ?string $menuLock,
    ): AdminPage {
        $resource = new AdminPage();
        $resource->id = (int) $page->getId();
        $resource->status = PageStatus::tryFrom((int) $page->getStatus())?->getSlug() ?? '';
        $resource->disabled = (bool) $page->isDisabled();
        $resource->validationStatus = PageValidationStatus::tryFrom($page->getValidationStatus())?->getSlug() ?? '';
        $resource->category = PageCategory::tryFrom((int) $page->getCategory())?->getSlug() ?? '';
        $resource->landingPage = (bool) $page->isLandingPage();
        $resource->translations = self::translationsOf($this->locales, $translations);
        $resource->menus = array_map(
            fn(array $menu) => new AdminPageMenu(
                (int) $menu['id'],
                (string) $menu['name'],
                MenuPosition::tryFrom((int) $menu['position'])?->getSlug() ?? '',
            ),
            $menus,
        );
        $resource->tags = array_map(
            fn(array $tag) => new AdminPageTag($tag['id'], $tag['label'], $tag['color'], $tag['disabled']),
            $tags,
        );
        $resource->updatedAt = $page->getUpdateAt()?->format(\DateTimeInterface::ATOM);
        $resource->permissions = $permissions;
        $resource->menuLock = $menuLock;
        return $resource;
    }

    /**
     * Métas de la page dans $locale, vides quand elles manquent
     * @param Page $page
     * @param string $locale
     * @return AdminPageMetas
     */
    private function metasOf(Page $page, string $locale): AdminPageMetas
    {
        $values = [];
        foreach ($page->getPageMetas() as $meta) {
            $translation = $meta->getPageMetaTranslationByLocale($locale);
            $values[(string) $meta->getName()] =
                $translation?->getLocale() === $locale ? (string) $translation->getValue() : '';
        }
        return new AdminPageMetas(
            $values[PageMeta::DESCRIPTION->value] ?? '',
            $values[PageMeta::KEYWORDS->value] ?? '',
            $values[PageMeta::AUTHOR->value] ?? '',
            $values[PageMeta::COPYRIGHT->value] ?? '',
        );
    }

    /**
     * Blocs de la page triés par emplacement, un bloc de type inconnu étant ignoré
     * @param Page $page
     * @param array<int, array{id: int, title: string, disabled: bool}> $faqs
     * @param array<int, array{id: int, title: string, disabled: bool, format: string, imageCount: int,
     *   visibleImageCount: int}> $carousels
     * @return AdminPageBlock[]
     */
    private function blocksOf(Page $page, array $faqs, array $carousels): array
    {
        $contents = $page->getPageContents()->toArray();
        usort(
            $contents,
            fn(PageContent $a, PageContent $b) => [$a->getRenderBlock(), $a->getRenderOrder(), $a->getId()] <=> [
                $b->getRenderBlock(),
                $b->getRenderOrder(),
                $b->getId(),
            ],
        );

        $blocks = [];
        foreach ($contents as $content) {
            $type = PageContentType::tryFrom((int) $content->getType());
            $faq = $faqs[(int) $content->getTypeId()] ?? null;
            $carousel = $carousels[(int) $content->getTypeId()] ?? null;
            $value = match ($type) {
                PageContentType::TEXT => new AdminPageTextBlock($this->textsOf($content)),
                PageContentType::FAQ => new AdminPageFaqBlock(
                    $faq === null ? null : new AdminPageFaq($faq['id'], $faq['title'], $faq['disabled']),
                ),
                PageContentType::LISTING => new AdminPageListingBlock(
                    PageCategory::tryFrom((int) $content->getTypeId())?->getSlug() ?? '',
                ),
                PageContentType::CAROUSEL => new AdminPageCarouselBlock(
                    $carousel === null ? null : new AdminPageCarousel(...$carousel),
                ),
                default => null,
            };
            if ($type !== null && $value !== null) {
                $blocks[] = new AdminPageBlock(
                    $content->getId(),
                    (int) $content->getRenderBlock(),
                    $type->getSlug(),
                    $value,
                );
            }
        }
        return $blocks;
    }

    /**
     * Texte d'un bloc dans chaque langue du site, vide pour une langue sans traduction
     * @param PageContent $content
     * @return AdminPageBlockText[]
     */
    private function textsOf(PageContent $content): array
    {
        $texts = [];
        foreach ($content->getPageContentTranslations() as $translation) {
            $texts[(string) $translation->getLocale()] = (string) $translation->getText();
        }
        return array_map(fn(string $locale) => new AdminPageBlockText($locale, $texts[$locale] ?? ''), $this->locales);
    }

    /**
     * État de la validation, auteur et date effacés quand la page n'est ni en attente ni refusée
     * @param Page $page
     * @param AdminAuthor|null $user auteur de la soumission
     * @return AdminPageValidationState
     */
    private function validationOf(Page $page, ?AdminAuthor $user): AdminPageValidationState
    {
        $status = PageValidationStatus::tryFrom($page->getValidationStatus()) ?? PageValidationStatus::NONE;
        if ($status === PageValidationStatus::NONE) {
            return new AdminPageValidationState($status->getSlug(), null, null, null);
        }
        return new AdminPageValidationState(
            $status->getSlug(),
            $user,
            $page->getValidationAt()?->format(\DateTimeInterface::ATOM),
            $page->getValidationComment(),
        );
    }
}
