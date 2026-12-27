<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Applique à une page son contenu au format de l'API d'administration (AbstractPageContentInput::toContent())
 */

namespace App\Service\Api\Admin\Content\Page;

use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageContent;
use App\Entity\Admin\Content\Page\PageContentTranslation;
use App\Entity\Admin\Content\Page\PageMeta;
use App\Entity\Admin\Content\Page\PageMetaTranslation;
use App\Entity\Admin\Content\Page\PageTranslation;
use App\Entity\Admin\Content\Tag\Tag;
use App\Enum\Admin\Comment\CommentStatus;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Enum\Admin\Content\Page\PageMeta as PageMetaName;
use App\Enum\Admin\Content\Page\PageRender;
use App\Service\Api\AppApiService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class PageContentWriter extends AppApiService
{
    /**
     * Applique les champs présents de $content, un champ absent restant inchangé. Les blocs, tags et menus envoyés
     * remplacent la liste entière ; un bloc garde son identifiant tant qu'il est envoyé avec
     * @param Page $page
     * @param array{category?: string, render?: string, headerImage?: ?string, comments?: array{open: bool,
     *   rule: string}, translations?: list<array{locale: string, title: string, slug: string, metas: ?array<string,
     *   string>}>, blocks?: list<array{id: ?int, slot: int, type: string, content: array{translations: list<array{
     *   locale: string, text: string}>, faq: ?int, category: ?string, carousel?: ?int}}>, tags?: int[],
     *   menus?: int[]} $content
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function apply(Page $page, array $content): void
    {
        if (isset($content['category'])) {
            $page->setCategory((PageCategory::tryFromSlug($content['category']) ?? PageCategory::PAGE)->value);
        }
        if (isset($content['render'])) {
            $page->setRender((PageRender::tryFromSlug($content['render']) ?? PageRender::ONE_BLOCK)->value);
        }
        if (array_key_exists('headerImage', $content)) {
            $page->setHeaderImg(trim((string) $content['headerImage']) ?: null);
        }
        if (isset($content['comments'])) {
            $page->setIsOpenComment($content['comments']['open']);
            $page->setRuleComment(
                (CommentStatus::tryFromSlug($content['comments']['rule']) ?? CommentStatus::WAIT_VALIDATION)->value,
            );
        }
        foreach ($content['translations'] ?? [] as $translation) {
            $this->applyTranslation($page, $translation);
        }
        if (isset($content['blocks'])) {
            $this->applyBlocks($page, $content['blocks']);
        }
        if (isset($content['tags'])) {
            $this->applyTags($page, $content['tags']);
        }
        if (isset($content['menus'])) {
            $this->applyMenus($page, $content['menus']);
        }
    }

    /**
     * Remplit l'auteur et le copyright laissés vides dans chaque langue
     * @param Page $page
     * @param string $author
     * @param string $copyright
     * @return void
     */
    public function fillDefaultMetas(Page $page, string $author, string $copyright): void
    {
        foreach ($this->getLocales() as $locale) {
            foreach (
                [PageMetaName::AUTHOR->value => $author, PageMetaName::COPYRIGHT->value => $copyright]
                as $name => $value
            ) {
                $translation = $this->metaTranslation($page, $name, $locale);
                if (trim((string) $translation->getValue()) === '') {
                    $translation->setValue($value);
                }
            }
        }
    }

    /**
     * Titre, slug et métas d'une langue, traduction créée si la page ne l'a pas
     * @param Page $page
     * @param array{locale: string, title: string, slug: string, metas: ?array<string, string>} $data
     * @return void
     */
    private function applyTranslation(Page $page, array $data): void
    {
        $translation = null;
        foreach ($page->getPageTranslations() as $candidate) {
            if ($candidate->getLocale() === $data['locale']) {
                $translation = $candidate;
            }
        }
        if ($translation === null) {
            $translation = (new PageTranslation())->setLocale($data['locale']);
            $page->addPageTranslation($translation);
        }
        $translation->setTitre($data['title'])->setUrl($data['slug']);

        foreach (PageMetaName::cases() as $name) {
            if (isset($data['metas'][$name->value])) {
                $this->metaTranslation($page, $name->value, $data['locale'])->setValue($data['metas'][$name->value]);
            }
        }
    }

    /**
     * Traduction de la méta $name dans $locale, méta et traduction créées si besoin
     * @param Page $page
     * @param string $name
     * @param string $locale
     * @return PageMetaTranslation
     */
    private function metaTranslation(Page $page, string $name, string $locale): PageMetaTranslation
    {
        $meta = null;
        foreach ($page->getPageMetas() as $candidate) {
            if ($candidate->getName() === $name) {
                $meta = $candidate;
            }
        }
        if ($meta === null) {
            $meta = (new PageMeta())->setName($name);
            $page->addPageMeta($meta);
        }
        foreach ($meta->getPageMetaTranslations() as $translation) {
            if ($translation->getLocale() === $locale) {
                return $translation;
            }
        }
        $translation = (new PageMetaTranslation())->setLocale($locale)->setValue('');
        $meta->addPageMetaTranslation($translation);
        return $translation;
    }

    /**
     * Blocs envoyés : un bloc existant est modifié sur place, un bloc absent supprimé
     * @param Page $page
     * @param list<array{id: ?int, slot: int, type: string, content: array{translations: list<array{locale: string,
     *   text: string}>, faq: ?int, category: ?string, carousel?: ?int}}> $blocks
     * @return void
     */
    private function applyBlocks(Page $page, array $blocks): void
    {
        $existing = [];
        foreach ($page->getPageContents() as $content) {
            $existing[(int) $content->getId()] = $content;
        }

        $kept = [];
        foreach ($blocks as $block) {
            $content = $block['id'] === null ? null : $existing[$block['id']] ?? null;
            if ($content === null) {
                $content = new PageContent();
                $page->addPageContent($content);
            } else {
                $kept[(int) $content->getId()] = true;
            }
            $type = PageContentType::tryFromSlug($block['type']) ?? PageContentType::TEXT;
            $content->setRenderBlock($block['slot'])->setRenderOrder(1)->setType($type->value);

            $typeId = match ($type) {
                PageContentType::FAQ => $block['content']['faq'],
                PageContentType::LISTING => PageCategory::tryFromSlug((string) $block['content']['category'])?->value,
                PageContentType::CAROUSEL => $block['content']['carousel'] ?? null,
                default => null,
            };
            $content->setTypeId($typeId);
            $this->applyTexts($content, $type === PageContentType::TEXT ? $block['content']['translations'] : []);
        }

        foreach ($existing as $id => $content) {
            if (!isset($kept[$id])) {
                $page->removePageContent($content);
            }
        }
    }

    /**
     * Texte de chaque langue envoyée, les autres langues retirées
     * @param PageContent $content
     * @param list<array{locale: string, text: string}> $texts
     * @return void
     */
    private function applyTexts(PageContent $content, array $texts): void
    {
        $byLocale = array_column($texts, 'text', 'locale');
        foreach ($content->getPageContentTranslations()->toArray() as $translation) {
            $locale = (string) $translation->getLocale();
            if (array_key_exists($locale, $byLocale)) {
                $translation->setText($byLocale[$locale]);
                unset($byLocale[$locale]);
            } else {
                $content->removePageContentTranslation($translation);
            }
        }
        foreach ($byLocale as $locale => $text) {
            $content->addPageContentTranslation(
                (new PageContentTranslation())->setLocale((string) $locale)->setText($text),
            );
        }
    }

    /**
     * @param Page $page
     * @param int[] $ids
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function applyTags(Page $page, array $ids): void
    {
        foreach ($page->getTags()->toArray() as $tag) {
            if (!in_array($tag->getId(), $ids, true)) {
                $page->removeTag($tag);
            }
        }
        /** @var Tag[] $tags */
        $tags = $ids === [] ? [] : $this->getRepository(Tag::class)->findBy(['id' => $ids]);
        foreach ($tags as $tag) {
            $page->addTag($tag);
        }
    }

    /**
     * @param Page $page
     * @param int[] $ids
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function applyMenus(Page $page, array $ids): void
    {
        foreach ($page->getMenus()->toArray() as $menu) {
            if (!in_array($menu->getId(), $ids, true)) {
                $page->removeMenu($menu);
            }
        }
        /** @var Menu[] $menus */
        $menus = $ids === [] ? [] : $this->getRepository(Menu::class)->findBy(['id' => $ids]);
        foreach ($menus as $menu) {
            $page->addMenu($menu);
        }
    }
}
