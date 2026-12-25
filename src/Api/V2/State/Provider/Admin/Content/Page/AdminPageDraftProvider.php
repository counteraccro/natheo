<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider du brouillon d'une page de l'administration
 */

namespace App\Api\V2\State\Provider\Admin\Content\Page;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Put;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\Content\Page\AdminPageMapper;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Api\V2\Resource\Admin\Content\Page\AdminPageDraft;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Service\Api\Admin\Content\Page\ApiAdminPageDraftService;
use App\Service\Api\Admin\Content\Page\ApiAdminPageService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminPageDraft>
 */
final readonly class AdminPageDraftProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminPageService $pageService,
        private ApiAdminPageDraftService $draftService,
        private AdminPermissionResolver $permissionResolver,
        private TranslatorInterface $translator,
    ) {}

    /**
     * Brouillon de la page, null pour un PUT sur une page sans brouillon (création)
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminPageDraft|null
     * @throws NotFoundException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?AdminPageDraft
    {
        $page =
            $this->pageService->find((int) ($uriVariables['id'] ?? 0)) ??
            throw new NotFoundException($this->translator->trans('page.error.not_found', domain: 'page'));
        $draft = $this->draftService->find($page);
        if ($draft === null) {
            if ($operation instanceof Put) {
                return null;
            }
            throw new NotFoundException($this->translator->trans('page.error.draft_not_found', domain: 'page'));
        }
        return $this->map($page, $draft);
    }

    /**
     * Ressource du brouillon, lue sur la copie de travail de la page, partagée avec les processors
     * @param Page $page
     * @param PageDraft $draft
     * @return AdminPageDraft
     */
    public function map(Page $page, PageDraft $draft): AdminPageDraft
    {
        $copy = $this->draftService->createCopy($page, $draft);
        try {
            $content = $this->mapCopy($copy);
        } finally {
            $this->draftService->release($copy);
        }

        $resource = new AdminPageDraft();
        $resource->id = (int) $page->getId();
        $resource->copyContent($content);
        $resource->title = $content->title;
        $user = $draft->getUser();
        $resource->author = $user === null ? null : new AdminAuthor((int) $user->getId(), (string) $user->getLogin());
        $resource->createdAt = $draft->getCreatedAt()?->format(\DateTimeInterface::ATOM);
        $resource->updatedAt = $draft->getUpdateAt()?->format(\DateTimeInterface::ATOM);
        return $resource;
    }

    /**
     * Contenu d'une copie de travail, lu sur ses collections en mémoire et non en base
     * @param Page $copy
     * @return AdminPage
     */
    public function mapCopy(Page $copy): AdminPage
    {
        $locale = $this->pageService->getContentLocale();
        $defaultLocale = $this->pageService->getDefaultLocale();
        $translations = [];
        foreach ($copy->getPageTranslations() as $translation) {
            $translations[(string) $translation->getLocale()] = [
                'title' => (string) $translation->getTitre(),
                'slug' => (string) $translation->getUrl(),
            ];
        }
        $menus = [];
        foreach ($copy->getMenus() as $menu) {
            $menus[] = [
                'id' => (int) $menu->getId(),
                'name' => (string) $menu->getName(),
                'position' => (int) $menu->getPosition(),
            ];
        }
        $tags = [];
        foreach ($copy->getTags() as $tag) {
            $tags[] = [
                'id' => (int) $tag->getId(),
                'label' => (string) $tag->getTagTranslationByLocale($locale, $defaultLocale)?->getLabel(),
                'color' => (string) $tag->getColor(),
                'disabled' => (bool) $tag->isDisabled(),
            ];
        }
        usort($tags, fn(array $a, array $b) => [$a['label'], $a['id']] <=> [$b['label'], $b['id']]);

        return (new AdminPageMapper($this->pageService->getLocales()))->map(
            $copy,
            AdminPageMapper::titleOf($translations, $locale, $defaultLocale),
            $menus,
            $tags,
            $this->pageService->getBlockFaqs($copy),
            $this->pageService->getBlockCarousels($copy),
            ['count' => 0, 'draft' => false],
            $this->permissionResolver->forContent($copy),
            null,
            ['publish' => false, 'submit' => false, 'validate' => false],
            [],
        );
    }
}
