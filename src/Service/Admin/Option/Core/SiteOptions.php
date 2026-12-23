<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de la catégorie Site : nom, adresse, thème et langue du site public
 */

namespace App\Service\Admin\Option\Core;

use App\Enum\Admin\System\Option\OptionScope;
use App\Enum\Admin\System\Option\OptionType;
use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Admin\System\User\Role;
use App\Enum\Front\Template;
use App\Service\Admin\Option\AsOptionProvider;
use App\Service\Admin\Option\OptionCategory;
use App\Service\Admin\Option\OptionDefinition;
use App\Service\Admin\Option\OptionProviderInterface;
use App\Service\Global\SupportedLocales;
use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

#[AsOptionProvider]
final readonly class SiteOptions implements OptionProviderInterface
{
    /**
     * Identifiant de la catégorie
     * @var string
     */
    public const string CATEGORY = 'site';

    public function __construct(private SupportedLocales $supportedLocales) {}

    /**
     * @return OptionCategory[]
     */
    public function getCategories(): array
    {
        return [
            new OptionCategory(
                self::CATEGORY,
                OptionScope::SYSTEM,
                t('option_system.category.site.title', domain: 'option_system'),
                t('option_system.category.site.description', domain: 'option_system'),
                'globe',
                10,
            ),
        ];
    }

    /**
     * @return OptionDefinition[]
     */
    public function getOptions(): array
    {
        return [
            new OptionDefinition(
                key: SystemOption::SITE_NAME,
                category: self::CATEGORY,
                position: 10,
                type: OptionType::TEXT,
                label: t('option_system.option.site_name.label', domain: 'option_system'),
                default: 'Nathéo CMS',
                help: t('option_system.option.site_name.help', domain: 'option_system'),
                placeholder: t('option_system.option.site_name.placeholder', domain: 'option_system'),
                required: true,
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::SITE_ADDRESS,
                category: self::CATEGORY,
                position: 20,
                type: OptionType::URL,
                label: t('option_system.option.site_address.label', domain: 'option_system'),
                default: 'http://www.value-must-be-change.com',
                help: t('option_system.option.site_address.help', domain: 'option_system'),
                placeholder: t('option_system.option.site_address.placeholder', domain: 'option_system'),
                required: true,
                public: true,
                role: Role::SUPER_ADMIN->value,
            ),
            new OptionDefinition(
                key: SystemOption::SITE_OPEN,
                category: self::CATEGORY,
                position: 30,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.site_open.label', domain: 'option_system'),
                default: false,
                help: t('option_system.option.site_open.help', domain: 'option_system'),
            ),
            new OptionDefinition(
                key: SystemOption::SITE_THEME,
                category: self::CATEGORY,
                position: 40,
                type: OptionType::CHOICE,
                label: t('option_system.option.site_theme.label', domain: 'option_system'),
                default: Template::NATHEO_HORIZON->value,
                help: t('option_system.option.site_theme.help', domain: 'option_system'),
                choices: $this->getThemes(),
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::DEFAULT_LANGUAGE,
                category: self::CATEGORY,
                position: 50,
                type: OptionType::CHOICE,
                label: t('option_system.option.default_language.label', domain: 'option_system'),
                default: $this->supportedLocales->getAll()[0],
                help: t('option_system.option.default_language.help', domain: 'option_system'),
                choices: $this->getLocales(),
            ),
        ];
    }

    /**
     * Thèmes du site, indexés par valeur
     * @return array<string, string>
     */
    private function getThemes(): array
    {
        $themes = [];
        foreach (Template::cases() as $template) {
            $themes[$template->value] = $template->getLabel();
        }
        return $themes;
    }

    /**
     * Langues du site, indexées par code
     * @return array<string, TranslatableMessage>
     */
    private function getLocales(): array
    {
        $locales = [];
        foreach ($this->supportedLocales->getAll() as $locale) {
            $locales[$locale] = new TranslatableMessage('global.locale.' . $locale, domain: 'messages');
        }
        return $locales;
    }
}
