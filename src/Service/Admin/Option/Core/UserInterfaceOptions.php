<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de l'utilisateur de la catégorie Personnalisation de l'administration
 */

namespace App\Service\Admin\Option\Core;

use App\Enum\Admin\AdminTemplate;
use App\Enum\Admin\System\Option\OptionScope;
use App\Enum\Admin\System\Option\OptionType;
use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Admin\System\Option\UserOption;
use App\Service\Admin\Option\AsOptionProvider;
use App\Service\Admin\Option\OptionCategory;
use App\Service\Admin\Option\OptionDefinition;
use App\Service\Admin\Option\OptionProviderInterface;
use App\Service\Global\SupportedLocales;
use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

#[AsOptionProvider]
final readonly class UserInterfaceOptions implements OptionProviderInterface
{
    /**
     * Identifiant de la catégorie
     * @var string
     */
    public const string CATEGORY = 'interface';

    public function __construct(private SupportedLocales $supportedLocales) {}

    /**
     * @return OptionCategory[]
     */
    public function getCategories(): array
    {
        return [
            new OptionCategory(
                self::CATEGORY,
                OptionScope::USER,
                t('user.option_category.interface.title', domain: 'user'),
                t('user.option_category.interface.description', domain: 'user'),
                'sliders',
                10,
            ),
        ];
    }

    /**
     * @return OptionDefinition[]
     */
    public function getOptions(): array
    {
        $locales = [];
        foreach ($this->supportedLocales->getAll() as $locale) {
            $locales[$locale] = new TranslatableMessage('global.locale.' . $locale, domain: 'messages');
        }
        $themes = [];
        foreach (AdminTemplate::cases() as $theme) {
            $themes[$theme->value] = $theme->getLabel();
        }

        return [
            new OptionDefinition(
                key: UserOption::LANGUAGE,
                category: self::CATEGORY,
                position: 10,
                type: OptionType::CHOICE,
                label: t('user.option.language.label', domain: 'user'),
                help: t('user.option.language.help', domain: 'user'),
                choices: $locales,
                defaultFrom: SystemOption::DEFAULT_LANGUAGE,
            ),
            new OptionDefinition(
                key: UserOption::ITEMS_PER_PAGE,
                category: self::CATEGORY,
                position: 20,
                type: OptionType::CHOICE,
                label: t('user.option.items_per_page.label', domain: 'user'),
                help: t('user.option.items_per_page.help', domain: 'user'),
                choices: AdminOptions::itemsPerPage(),
                defaultFrom: SystemOption::ITEMS_PER_PAGE,
            ),
            new OptionDefinition(
                key: UserOption::ADMIN_THEME,
                category: self::CATEGORY,
                position: 30,
                type: OptionType::CHOICE,
                label: t('user.option.admin_theme.label', domain: 'user'),
                default: AdminTemplate::default()->value,
                help: t('user.option.admin_theme.help', domain: 'user'),
                choices: $themes,
            ),
        ];
    }
}
