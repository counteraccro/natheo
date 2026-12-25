<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Validation du contenu d'une page en écriture
 */

namespace App\Api\V2\Validator\Admin\Content\Page;

use App\Api\V2\Input\Admin\Content\Page\AbstractPageContentInput;
use App\Api\V2\Input\Admin\Content\Page\CreatePageInput;
use App\Api\V2\Input\Admin\Content\Page\PageBlockInput;
use App\Api\V2\Input\Admin\Content\Page\PageMetasInput;
use App\Api\V2\Input\Admin\Content\Page\PageTranslationInput;
use App\Api\V2\Input\Admin\Content\Page\PutPageDraftInput;
use App\Api\V2\Input\Admin\Content\Page\UpdatePageInput;
use App\Api\V2\Output\Admin\Content\Page\AdminPageBlock;
use App\Api\V2\Output\Admin\Content\Page\AdminPageMenu;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTranslation;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Api\V2\State\Provider\Admin\Content\Page\AdminPageProvider;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Enum\Admin\Content\Page\PageRender;
use App\Service\Api\Admin\Content\Page\ApiAdminPageService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

use function Symfony\Component\Translation\t;

final class ValidPageContentValidator extends AbstractTranslatedInputValidator
{
    /**
     * Longueur maximale d'un titre, d'un slug et des métas sauf la description
     * @var int
     */
    private const int MAX_LENGTH = 255;

    /**
     * Longueur maximale de la méta description
     * @var int
     */
    private const int DESCRIPTION_MAX_LENGTH = 300;

    /**
     * Format d'un slug
     * @var string
     */
    private const string SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /**
     * Adresse d'image acceptée par Natheo-Editor : web ou chemin du site
     * @var string
     */
    private const string IMAGE_PATTERN = '#^(https?://\S+|/(?!/)\S*)$#i';

    public function __construct(
        private readonly ApiAdminPageService $pageService,
        private readonly AdminPageProvider $pageProvider,
        private readonly RequestStack $requestStack,
    ) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof ValidPageContent)) {
            throw new UnexpectedTypeException($constraint, ValidPageContent::class);
        }
        if (!($value instanceof AbstractPageContentInput)) {
            return;
        }

        $previous = $this->getReference($value);
        $isFull = $value instanceof CreatePageInput || $value instanceof PutPageDraftInput;

        if ($isFull) {
            foreach (['category' => $value->category, 'render' => $value->render] as $field => $sent) {
                if ($sent === null) {
                    $this->addViolation(t('page.error.required', domain: 'page'), $field);
                }
            }
        }
        $this->validateTranslations($value->translations, $previous, $isFull);
        $this->validateBlocks($value, $previous);
        $this->validateMenus($value->menus, $previous);

        $headerImage = trim((string) $value->getHeaderImage());
        if ($headerImage !== '' && (!preg_match(self::IMAGE_PATTERN, $headerImage) || mb_strlen($headerImage) > 2000)) {
            $this->addViolation(t('page.error.header_image', domain: 'page'), 'headerImage');
        }
        if ($value instanceof UpdatePageInput && $value->landingPage === false) {
            $this->addViolation(t('page.error.landing.remove', domain: 'page'), 'landingPage');
        }
    }

    /**
     * Page enregistrée dont le contenu sert de référence : la page modifiée, la page en ligne pour son brouillon,
     * null à la création
     * @param AbstractPageContentInput $value
     * @return AdminPage|null
     */
    private function getReference(AbstractPageContentInput $value): ?AdminPage
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($value instanceof PutPageDraftInput) {
            $page = $this->pageService->find((int) $request?->attributes->get('id'));
            return $page === null ? null : $this->pageProvider->map($page);
        }
        $previous = $request?->attributes->get('previous_data');
        return $previous instanceof AdminPage ? $previous : null;
    }

    /**
     * Langues du site sans doublon, titre et slug requis, format du slug contrôlé quand il change, unicité du slug
     * @param PageTranslationInput[]|null $translations
     * @param AdminPage|null $previous
     * @param bool $allRequired chaque langue du site exigée
     * @return void
     */
    private function validateTranslations(?array $translations, ?AdminPage $previous, bool $allRequired): void
    {
        $locales = $this->pageService->getLocales();
        $currentSlugs = [];
        foreach ($previous?->translations ?? [] as $translation) {
            /** @var AdminPageTranslation $translation */
            $currentSlugs[$translation->locale] = $translation->slug;
        }

        $seen = [];
        foreach (array_values($translations ?? []) as $i => $translation) {
            $path = 'translations[' . $i . ']';
            if (!in_array($translation->locale, $locales, true)) {
                $this->addViolation(
                    t('page.error.locale', ['locale' => $translation->locale], 'page'),
                    $path . '.locale',
                );
                continue;
            }
            if (isset($seen[$translation->locale])) {
                $this->addViolation(
                    t('page.error.locale_duplicate', ['locale' => $translation->locale], 'page'),
                    $path . '.locale',
                );
                continue;
            }
            $seen[$translation->locale] = true;

            $title = trim($translation->title);
            if ($title === '') {
                $this->addViolation(t('page.error.title_blank', domain: 'page'), $path . '.title');
            } elseif (mb_strlen($title) > self::MAX_LENGTH) {
                $this->addViolation(
                    t('page.error.title_length', ['max' => self::MAX_LENGTH], 'page'),
                    $path . '.title',
                );
            }
            $this->validateSlug(trim($translation->slug), $translation->locale, $currentSlugs, $previous, $path);
            if ($translation->metas !== null) {
                $this->validateMetas($translation->metas, $path . '.metas');
            }
        }

        $missing = array_diff($locales, array_keys($seen));
        if ($allRequired && $missing !== []) {
            $this->addViolation(
                t('page.error.translations_required', ['locales' => implode(', ', $missing)], 'page'),
                'translations',
            );
        }
    }

    /**
     * @param string $slug
     * @param string $locale
     * @param array<string, string> $currentSlugs slugs enregistrés par langue
     * @param AdminPage|null $previous
     * @param string $path
     * @return void
     */
    private function validateSlug(
        string $slug,
        string $locale,
        array $currentSlugs,
        ?AdminPage $previous,
        string $path,
    ): void {
        $error = match (true) {
            $slug === '' => t('page.error.slug_blank', domain: 'page'),
            mb_strlen($slug) > self::MAX_LENGTH => t('page.error.slug_length', ['max' => self::MAX_LENGTH], 'page'),
            $slug !== ($currentSlugs[$locale] ?? null) && !preg_match(self::SLUG_PATTERN, $slug) => t(
                'page.error.slug_format',
                domain: 'page',
            ),
            $this->pageService->isSlugUsed($slug, $locale, $previous?->id) => t(
                'page.error.slug_used',
                ['slug' => $slug, 'locale' => $locale],
                'page',
            ),
            default => null,
        };
        if ($error !== null) {
            $this->addViolation($error, $path . '.slug');
        }
    }

    /**
     * @param PageMetasInput $metas
     * @param string $path
     * @return void
     */
    private function validateMetas(PageMetasInput $metas, string $path): void
    {
        $limits = [
            'description' => self::DESCRIPTION_MAX_LENGTH,
            'keywords' => self::MAX_LENGTH,
            'author' => self::MAX_LENGTH,
            'copyright' => self::MAX_LENGTH,
        ];
        foreach ($limits as $field => $max) {
            if (mb_strlen(trim($metas->{$field})) > $max) {
                $this->addViolation(t('page.error.meta_length', ['max' => $max], 'page'), $path . '.' . $field);
            }
        }
    }

    /**
     * Emplacements de la mise en page envoyée ou enregistrée, contenu selon le type, bloc existant de la page
     * @param AbstractPageContentInput $value
     * @param AdminPage|null $previous
     * @return void
     */
    private function validateBlocks(AbstractPageContentInput $value, ?AdminPage $previous): void
    {
        $render = PageRender::tryFromSlug($value->render ?? $previous?->render);
        if ($render === null) {
            return;
        }
        $max = $render->getBlockCount();

        if ($value->blocks === null) {
            $slots = array_map(fn(AdminPageBlock $block) => $block->slot, $previous?->blocks ?? []);
            if ($slots !== [] && max($slots) > $max) {
                $this->addViolation(t('page.error.blocks_layout', ['max' => $max], 'page'), 'render');
            }
            return;
        }

        $blockIds = array_map(fn(AdminPageBlock $block) => $block->id, $previous?->blocks ?? []);
        $locales = $this->pageService->getLocales();
        $slots = [];
        foreach (array_values($value->blocks) as $i => $block) {
            /** @var PageBlockInput $block */
            $path = 'blocks[' . $i . ']';
            if ($block->slot < 1 || $block->slot > $max) {
                $this->addViolation(t('page.error.block_slot', ['max' => $max], 'page'), $path . '.slot');
            } elseif (isset($slots[$block->slot])) {
                $this->addViolation(t('page.error.block_slot_duplicate', domain: 'page'), $path . '.slot');
            }
            $slots[$block->slot] = true;
            if ($block->id !== null && !in_array($block->id, $blockIds, true)) {
                $this->addViolation(t('page.error.block_unknown', domain: 'page'), $path . '.id');
            }

            $content = $block->content;
            switch (PageContentType::tryFromSlug($block->type)) {
                case PageContentType::TEXT:
                    $seen = [];
                    foreach (array_values($content?->translations ?? []) as $j => $text) {
                        $error = match (true) {
                            !in_array($text->locale, $locales, true) => t(
                                'page.error.locale',
                                ['locale' => $text->locale],
                                'page',
                            ),
                            isset($seen[$text->locale]) => t(
                                'page.error.locale_duplicate',
                                ['locale' => $text->locale],
                                'page',
                            ),
                            default => null,
                        };
                        if ($error !== null) {
                            $this->addViolation($error, $path . '.content.translations[' . $j . '].locale');
                        }
                        $seen[$text->locale] = true;
                    }
                    break;
                case PageContentType::FAQ:
                    if ($content?->faq === null) {
                        $this->addViolation(t('page.error.block_faq', domain: 'page'), $path . '.content.faq');
                    }
                    break;
                case PageContentType::LISTING:
                    if (PageCategory::tryFromSlug((string) $content?->category) === null) {
                        $this->addViolation(
                            t('page.error.block_category', domain: 'page'),
                            $path . '.content.category',
                        );
                    }
                    break;
                case PageContentType::CAROUSEL:
                    if ($content?->carousel === null) {
                        $this->addViolation(
                            t('page.error.block_carousel', domain: 'page'),
                            $path . '.content.carousel',
                        );
                    }
                    break;
                default:
                    $this->addViolation(t('page.error.block_type', domain: 'page'), $path . '.type');
            }
        }
    }

    /**
     * Un menu par position, un menu désactivé gardé seulement s'il est déjà affiché par la page
     * @param AdminMenu[]|null $menus
     * @param AdminPage|null $previous
     * @return void
     */
    private function validateMenus(?array $menus, ?AdminPage $previous): void
    {
        if ($menus === null) {
            return;
        }
        $currentIds = array_map(fn(AdminPageMenu $menu) => $menu->id, $previous?->menus ?? []);
        $entities = $this->pageService->findMenus(array_map(fn(AdminMenu $menu) => $menu->id, $menus));
        $positions = [];
        foreach (array_values($menus) as $i => $menu) {
            $entity = $entities[$menu->id] ?? null;
            if ($entity === null) {
                continue;
            }
            if (isset($positions[$entity->getPosition()])) {
                $this->addViolation(t('page.error.menu_position', domain: 'page'), 'menus[' . $i . ']');
            }
            $positions[$entity->getPosition()] = true;
            if ($entity->isDisabled() && !in_array($menu->id, $currentIds, true)) {
                $this->addViolation(t('page.error.menu_disabled', domain: 'page'), 'menus[' . $i . ']');
            }
        }
    }
}
