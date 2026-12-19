<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Remplit une ressource d'option de l'API d'administration à partir de sa définition et de sa valeur
 */

namespace App\Api\V2\Mapper\Admin\Global\Option;

use App\Api\V2\Output\Admin\Global\Option\AdminOptionCategory;
use App\Api\V2\Output\Admin\Global\Option\AdminOptionChoice;
use App\Api\V2\Output\Admin\Global\Option\AdminOptionTranslation;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Global\Option\AbstractAdminOption;
use App\Service\Admin\Option\OptionCategory;
use App\Service\Admin\Option\OptionDefinition;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class AdminOptionMapper
{
    public function __construct(private TranslatorInterface $translator) {}

    /**
     * @template T of AbstractAdminOption
     * @param T $resource ressource à remplir
     * @param OptionDefinition $definition
     * @param OptionCategory $category
     * @param bool|string $value valeur d'une option non traduisible
     * @param array<string, string> $translations textes par langue d'une option traduisible
     * @param string[] $locales langues du site, dans l'ordre des onglets
     * @return T
     */
    public function map(
        AbstractAdminOption $resource,
        OptionDefinition $definition,
        OptionCategory $category,
        bool|string $value,
        array $translations,
        array $locales,
    ): AbstractAdminOption {
        $resource->id = $definition->getId();
        $resource->type = $definition->type->getSlug();
        $resource->label = $this->trans($definition->label);
        $resource->help = $definition->help === null ? null : $this->trans($definition->help);
        $resource->placeholder = $definition->placeholder === null ? null : $this->trans($definition->placeholder);
        $resource->required = $definition->required;
        $resource->value = $definition->translatable ? null : $value;
        $resource->translations = $definition->translatable
            ? array_map(
                fn(string $locale) => new AdminOptionTranslation($locale, $translations[$locale] ?? ''),
                $locales,
            )
            : [];
        $resource->emptyFallback = $definition->emptyFallback;
        $resource->choices = array_map(
            fn(int|string $choice, string|TranslatableInterface $label) => new AdminOptionChoice(
                (string) $choice,
                $this->trans($label),
            ),
            array_keys($definition->choices),
            $definition->choices,
        );
        $resource->category = new AdminOptionCategory(
            $category->id,
            $this->trans($category->title),
            $this->trans($category->description),
            $category->icon,
            $category->position,
        );
        $resource->permissions = new Permissions(!$definition->readOnly, false, false);
        return $resource;
    }

    /**
     * @param string|TranslatableInterface $text
     * @return string
     */
    private function trans(string|TranslatableInterface $text): string
    {
        return is_string($text) ? $text : $text->trans($this->translator);
    }
}
