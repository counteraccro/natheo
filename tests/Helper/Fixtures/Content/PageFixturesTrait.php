<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Jeu de données pour les pages
 */

namespace App\Tests\Helper\Fixtures\Content;

use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageContent;
use App\Entity\Admin\Content\Page\PageContentTranslation;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Entity\Admin\Content\Page\PageMeta;
use App\Entity\Admin\Content\Page\PageMetaTranslation;
use App\Entity\Admin\Content\Page\PageStatistique;
use App\Entity\Admin\Content\Page\PageTranslation;
use App\Entity\Admin\Content\Tag\Tag;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Comment\CommentStatus;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Enum\Admin\Content\Page\PageRender;
use App\Enum\Admin\Content\Page\PageStatistics;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Tests\Helper\FakerTrait;

trait PageFixturesTrait
{
    use FakerTrait;

    /**
     * Créer une page
     * @param User|null $user
     * @param array $customData
     * @param bool $persist
     * @return Page
     */
    public function createPage(?User $user = null, array $customData = [], bool $persist = true): Page
    {
        if ($user === null) {
            $user = $this->createUserContributeur();
        }

        $data = [
            'user' => $user,
            'render' => PageRender::TWO_TWO_BLOCK->value,
            'status' => PageStatus::PUBLISH->value,
            'disabled' => self::getFaker()->boolean(),
            'category' => self::getFaker()->randomDigit(),
            'landingPage' => false,
            'isOpenComment' => self::getFaker()->boolean(),
            'ruleComment' => CommentStatus::WAIT_VALIDATION->value,
            'headerImg' => self::getFaker()->filePath(),
        ];

        $page = $this->initEntity(Page::class, array_merge($data, $customData));

        if ($persist) {
            $this->persistAndFlush($page);
        }
        return $page;
    }

    /**
     * Création d'une pageTranslation
     * @param Page|null $page
     * @param array $customData
     * @param bool $persist
     * @return PageTranslation
     */
    public function createPageTranslation(
        ?Page $page = null,
        array $customData = [],
        bool $persist = true,
    ): PageTranslation {
        if ($page === null) {
            $page = $this->createPage();
        }

        $data = [
            'page' => $page,
            'locale' => self::getFaker()->locale(),
            'titre' => self::getFaker()->text(),
            'url' => self::getFaker()->slug(),
        ];

        $pageTranslation = $this->initEntity(PageTranslation::class, array_merge($data, $customData));
        $pageTranslation->setPage($page);
        $page->addPageTranslation($pageTranslation);

        if ($persist) {
            $this->persistAndFlush($pageTranslation);
        }
        return $pageTranslation;
    }

    /**
     * Création d'un pageContent
     * @param Page|null $page
     * @param array $customData
     * @param bool $persist
     * @return PageContent
     */
    public function createPageContent(?Page $page = null, array $customData = [], bool $persist = true): PageContent
    {
        if ($page === null) {
            $page = $this->createPage();
        }

        $data = [
            'page' => $page,
            'renderBlock' => 1,
            'renderOrder' => 1,
            'type' => PageContentType::TEXT->value,
            'typeId' => null,
        ];

        $pageContent = $this->initEntity(PageContent::class, array_merge($data, $customData));
        $pageContent->setPage($page);
        $page->addPageContent($pageContent);

        if ($persist) {
            $this->persistAndFlush($pageContent);
        }
        return $pageContent;
    }

    /**
     * Création d'un PageContentTranslation
     * @param PageContent|null $pageContent
     * @param array $customData
     * @param bool $persist
     * @return PageContentTranslation
     */
    public function createPageContentTranslation(
        ?PageContent $pageContent = null,
        array $customData = [],
        bool $persist = true,
    ): PageContentTranslation {
        if ($pageContent === null) {
            $pageContent = $this->createPageContent();
        }
        $data = [
            'locale' => self::getFaker()->locale(),
            'text' => self::getFaker()->text(),
            'pageContent' => $pageContent,
        ];

        $pageContentTranslation = $this->initEntity(PageContentTranslation::class, array_merge($data, $customData));
        $pageContentTranslation->setPageContent($pageContent);
        $pageContent->addPageContentTranslation($pageContentTranslation);

        if ($persist) {
            $this->persistAndFlush($pageContentTranslation);
        }
        return $pageContentTranslation;
    }

    /**
     * Création d'une page statistique
     * @param Page|null $page
     * @param array $customData
     * @param bool $persist
     * @return PageStatistique
     */
    public function createPageStatistique(
        ?Page $page = null,
        array $customData = [],
        bool $persist = true,
    ): PageStatistique {
        if ($page === null) {
            $page = $this->createPage();
        }

        $data = [
            'page' => $page,
            'key' => self::getFaker()->text(),
            'value' => self::getFaker()->text(),
        ];
        $pageStatistique = $this->initEntity(PageStatistique::class, array_merge($data, $customData));
        $pageStatistique->setPage($page);
        $page->addPageStatistique($pageStatistique);

        if ($persist) {
            $this->persistAndFlush($pageStatistique);
        }
        return $pageStatistique;
    }

    /**
     * Création d'une page Meta
     * @param Page|null $page
     * @param array $customData
     * @param bool $persist
     * @return PageMeta
     */
    public function createPageMeta(?Page $page = null, array $customData = [], bool $persist = true): PageMeta
    {
        if ($page === null) {
            $page = $this->createPage();
        }

        $data = [
            'page' => $page,
            'name' => self::getFaker()->text(30),
        ];

        $pageMeta = $this->initEntity(PageMeta::class, array_merge($data, $customData));
        $pageMeta->setPage($page);
        $page->addPageMeta($pageMeta);

        if ($persist) {
            $this->persistAndFlush($pageMeta);
        }
        return $pageMeta;
    }

    /**
     * Création page meta translation
     * @param PageMeta|null $pageMeta
     * @param array $customData
     * @param bool $persist
     * @return PageMetaTranslation
     */
    public function createPageMetaTranslation(
        ?PageMeta $pageMeta = null,
        array $customData = [],
        bool $persist = true,
    ): PageMetaTranslation {
        if ($pageMeta === null) {
            $pageMeta = $this->createPageMeta();
        }

        $data = [
            'pageMeta' => $pageMeta,
            'locale' => self::getFaker()->locale(),
            'value' => self::getFaker()->text(),
        ];
        $pageMetaTranslation = $this->initEntity(PageMetaTranslation::class, array_merge($data, $customData));
        $pageMetaTranslation->setPageMeta($pageMeta);
        $pageMeta->addPageMetaTranslation($pageMetaTranslation);

        if ($persist) {
            $this->persistAndFlush($pageMetaTranslation);
        }
        return $pageMetaTranslation;
    }

    /**
     * Création d'un pageMenu
     * @param Page|null $page
     * @param Menu|null $menu
     * @param bool $persist
     * @return Page
     */
    public function createPageMenu(?Page $page = null, ?Menu $menu = null, bool $persist = true): Page
    {
        if ($page === null) {
            $page = $this->createPage();
        }

        if ($menu === null) {
            $menu = $this->createMenu();
        }

        $page->addMenu($menu);
        $menu->addPage($page);

        if ($persist) {
            $this->persistAndFlush($page);
        }
        return $page;
    }

    /**
     * Création d'un pageTag
     * @param Page|null $page
     * @param Tag|null $tag
     * @param bool $persist
     * @return Page
     */
    public function createPageTag(?Page $page = null, ?Tag $tag = null, bool $persist = true): Page
    {
        if ($page === null) {
            $page = $this->createPage();
        }

        if ($tag === null) {
            $tag = $this->createTag();
            foreach ($this->locales as $locale) {
                $this->createTagTranslation($tag, ['locale' => $locale]);
            }
        }

        $page->addTag($tag);
        $tag->addPage($page);

        if ($persist) {
            $this->persistAndFlush($page);
        }
        return $page;
    }

    /**
     * Création d'un jeu de donnée de page complet
     * @param User|null $user propriétaire, un contributeur créé à la volée par défaut
     * @return Page
     */
    public function createPageAllDataDefault(?User $user = null): Page
    {
        $page = $this->createPage(
            $user,
            customData: [
                'render' => PageRender::TWO_BLOCK_BOTTOM->value,
                'disabled' => false,
                'category' => PageCategory::PAGE->value,
                'isOpenComment' => true,
            ],
        );

        foreach ($this->locales as $locale) {
            $this->createPageTranslation($page, ['locale' => $locale]);
        }

        $faq = $this->createFaqAllDataDefault();
        $this->createPageContent($page, [
            'renderBlock' => 1,
            'renderOrder' => 1,
            'type' => PageContentType::FAQ->value,
            'typeId' => $faq->getId(),
        ]);
        $pageContent = $this->createPageContent($page, ['renderBlock' => 2, 'renderOrder' => 1]);
        foreach ($this->locales as $locale) {
            $this->createPageContentTranslation($pageContent, ['locale' => $locale]);
        }

        $pageMeta = $this->createPageMeta($page);
        foreach ($this->locales as $locale) {
            $this->createPageMetaTranslation($pageMeta, ['locale' => $locale]);
        }

        $this->createPageTag($page);

        $this->createPageTag($page);

        $this->createPageStatistique($page, [
            'key' => PageStatistics::NB_READ->value,
            'value' => strval(self::getFaker()->randomNumber(3)),
        ]);
        $this->createPageStatistique($page, [
            'key' => PageStatistics::NB_VISITEUR->value,
            'value' => strval(self::getFaker()->randomNumber(3)),
        ]);
        return $page;
    }

    /**
     * Brouillon d'une page publiée, au format du contenu de l'API d'administration : titres « Brouillon <locale> »
     * et un seul bloc texte
     * @param Page $page
     * @param int[] $menuIds menus du brouillon
     * @return PageDraft
     */
    public function createPageDraft(Page $page, array $menuIds = []): PageDraft
    {
        $translations = [];
        $texts = [];
        foreach ($page->getPageTranslations() as $translation) {
            $translations[] = [
                'locale' => $translation->getLocale(),
                'title' => 'Brouillon ' . $translation->getLocale(),
                'slug' => $translation->getUrl(),
                'metas' => null,
            ];
            $texts[] = ['locale' => $translation->getLocale(), 'text' => 'Texte du brouillon'];
        }
        $draft = (new PageDraft())->setPage($page)->setData([
            'category' => PageCategory::tryFrom((int) $page->getCategory())?->getSlug() ?? 'page',
            'render' => PageRender::ONE_BLOCK->getSlug(),
            'headerImage' => $page->getHeaderImg(),
            'comments' => [
                'open' => true,
                'rule' => CommentStatus::tryFrom((int) $page->getRuleComment())?->getSlug() ?? 'wait_validation',
            ],
            'translations' => $translations,
            'blocks' => [
                [
                    'id' => null,
                    'slot' => 1,
                    'type' => PageContentType::TEXT->getSlug(),
                    'content' => ['translations' => $texts, 'faq' => null, 'category' => null],
                ],
            ],
            'tags' => [],
            'menus' => $menuIds,
        ]);
        $this->persistAndFlush($draft);
        return $draft;
    }

    /**
     * Brouillon d'une page réduit à un bloc
     * @param Page $page
     * @param array<string, mixed> $content contenu du bloc
     * @return PageDraft
     */
    public function createPageBlockDraft(Page $page, array $content): PageDraft
    {
        $draft = (new PageDraft())
            ->setPage($this->em->find(Page::class, $page->getId()))
            ->setData(['blocks' => [['content' => $content]]]);
        $this->persistAndFlush($draft);
        return $draft;
    }
}
