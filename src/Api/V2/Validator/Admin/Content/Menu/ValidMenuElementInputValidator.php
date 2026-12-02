<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valide ValidMenuElementInput, messages du domaine menu rattachés au champ en erreur
 */

namespace App\Api\V2\Validator\Admin\Content\Menu;

use App\Api\V2\Input\Admin\Content\Menu\CreateMenuElementInput;
use App\Api\V2\Input\Admin\Content\Menu\MenuElementTranslationInput;
use App\Api\V2\Input\Admin\Content\Menu\UpdateMenuElementInput;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuElement;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use App\Enum\Admin\Content\Menu\MenuElementLink;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Service\Api\Admin\Content\Menu\ApiAdminMenuService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

use function Symfony\Component\Translation\t;

final class ValidMenuElementInputValidator extends AbstractTranslatedInputValidator
{
    /**
     * Longueur maximale d'un libellé
     * @var int
     */
    private const int LABEL_MAX_LENGTH = 255;

    public function __construct(
        private readonly ApiAdminMenuService $menuService,
        private readonly RequestStack $requestStack,
    ) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof ValidMenuElementInput)) {
            throw new UnexpectedTypeException($constraint, ValidMenuElementInput::class);
        }
        if ($value instanceof CreateMenuElementInput) {
            $this->validateParent($value->parent?->id, (int) $value->menu?->id, null);
            $link = $value->resolveLink();
            if ($link === MenuElementLink::PAGE && $value->page === null) {
                $this->addViolation(t('menu.error.page_required', domain: 'menu'), 'page');
            }
            $this->validateTranslations($value->translations, true, $link === MenuElementLink::URL, null);
            if ($value->layout !== null) {
                $this->validateLayout((int) $value->menu?->id, $value->parent === null);
            }
            return;
        }
        if (!($value instanceof UpdateMenuElementInput)) {
            return;
        }

        $previous = $this->requestStack->getCurrentRequest()?->attributes->get('previous_data');
        if (!($previous instanceof AdminMenuElement)) {
            return;
        }
        if ($value->isParentSent()) {
            $this->validateParent($value->getParent()?->id, (int) $previous->menu?->id, $previous->id);
        }
        $previousLink = MenuElementLink::tryFromSlug($previous->link) ?? MenuElementLink::URL;
        $link = $value->resolveLink($previousLink);
        $page = $value->isPageSent() ? $value->getPage() : $previous->page;
        if ($link === MenuElementLink::PAGE && $page === null) {
            $this->addViolation(t('menu.error.page_required', domain: 'menu'), 'page');
        }
        $this->validateTranslations($value->translations ?? [], false, $link === MenuElementLink::URL, $previous);
        if ($value->isLayoutSent() && $value->getLayout() !== null) {
            $topLevel = $value->isParentSent() ? $value->getParent() === null : $previous->parent === null;
            $this->validateLayout((int) $previous->menu?->id, $topLevel);
        }
    }

    /**
     * Une mise en page de sous-menu n'est choisie que pour un élément de premier niveau d'un menu du haut de page
     * @param int $menuId
     * @param bool $topLevel l'élément est au premier niveau après l'écriture
     * @return void
     */
    private function validateLayout(int $menuId, bool $topLevel): void
    {
        if (!$topLevel) {
            $this->addViolation(t('menu.error.layout_level', domain: 'menu'), 'layout');
            return;
        }
        $type = MenuType::tryFrom((int) $this->menuService->find($menuId)?->getType());
        if (!in_array($type, MenuPosition::POSITION_HEADER->getTypes(), true)) {
            $this->addViolation(t('menu.error.layout_position', domain: 'menu'), 'layout');
        }
    }

    /**
     * Le parent appartient au même menu, et n'est ni l'élément ni l'un de ses descendants
     * @param int|null $parentId
     * @param int $menuId
     * @param int|null $elementId élément modifié, null à la création
     * @return void
     */
    private function validateParent(?int $parentId, int $menuId, ?int $elementId): void
    {
        if ($parentId === null) {
            return;
        }
        $parent = $this->menuService->findElement($parentId);
        if ($parent === null || (int) $parent->getMenu()?->getId() !== $menuId) {
            $this->addViolation(t('menu.error.parent_other_menu', domain: 'menu'), 'parent');
        } elseif ($elementId !== null && $this->menuService->isSelfOrDescendant($parent, $elementId)) {
            $this->addViolation(t('menu.error.parent_cycle', domain: 'menu'), 'parent');
        }
    }

    /**
     * Langues connues sans doublon, libellé non vide, lien externe de chaque langue quand l'élément mène à un lien
     * externe : celui envoyé, à défaut celui de l'élément
     * @param MenuElementTranslationInput[] $translations
     * @param bool $allRequired chaque langue du site exigée
     * @param bool $external l'élément mène à un lien externe après l'écriture
     * @param AdminMenuElement|null $previous élément avant la modification
     * @return void
     */
    private function validateTranslations(
        array $translations,
        bool $allRequired,
        bool $external,
        ?AdminMenuElement $previous,
    ): void {
        $locales = $this->menuService->getLocales();
        $seen = [];
        foreach (array_values($translations) as $i => $translation) {
            $path = 'translations[' . $i . ']';
            if (!in_array($translation->locale, $locales, true)) {
                $this->addViolation(
                    t('menu.error.locale', ['locale' => $translation->locale], 'menu'),
                    $path . '.locale',
                );
                continue;
            }
            if (isset($seen[$translation->locale])) {
                $this->addViolation(
                    t('menu.error.locale_duplicate', ['locale' => $translation->locale], 'menu'),
                    $path . '.locale',
                );
                continue;
            }
            $seen[$translation->locale] = true;

            $label = trim($translation->label);
            if ($label === '') {
                $this->addViolation(t('menu.error.label_blank', domain: 'menu'), $path . '.label');
            } elseif (mb_strlen($label) > self::LABEL_MAX_LENGTH) {
                $this->addViolation(
                    t('menu.error.label_length', ['max' => self::LABEL_MAX_LENGTH], 'menu'),
                    $path . '.label',
                );
            }
            if ($external && $translation->url !== null) {
                $this->validateUrl($translation->url, $path . '.url');
            }
        }

        $missing = array_values(array_diff($locales, array_keys($seen)));
        if ($allRequired && $missing !== []) {
            $this->addViolation(
                t('menu.error.translations_required', ['locales' => implode(', ', $missing)], 'menu'),
                'translations',
            );
            return;
        }
        if (!$external) {
            return;
        }
        $sentUrls = [];
        foreach ($translations as $translation) {
            if (isset($seen[$translation->locale]) && $translation->url !== null) {
                $sentUrls[$translation->locale] = true;
            }
        }
        $withoutUrl = [];
        foreach ($locales as $locale) {
            if (!isset($sentUrls[$locale]) && trim((string) $previous?->getTranslationValue($locale, 'url')) === '') {
                $withoutUrl[] = $locale;
            }
        }
        if ($withoutUrl !== []) {
            $this->addViolation(
                t('menu.error.url_required', ['locales' => implode(', ', $withoutUrl)], 'menu'),
                'translations',
            );
        }
    }

    /**
     * @param string $url
     * @param string $path
     * @return void
     */
    private function validateUrl(string $url, string $path): void
    {
        if (trim($url) === '') {
            $this->addViolation(t('menu.error.url_blank', domain: 'menu'), $path);
        } elseif (!$this->menuService->isAllowedExternalLink($url)) {
            $this->addViolation(t('menu.error.external_link', domain: 'menu'), $path);
        }
    }
}
