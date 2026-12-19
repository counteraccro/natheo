<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de la catégorie Référencement
 */

namespace App\Service\Admin\Option\Core;

use App\Enum\Admin\System\Option\OptionScope;
use App\Enum\Admin\System\Option\OptionType;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Option\AsOptionProvider;
use App\Service\Admin\Option\OptionCategory;
use App\Service\Admin\Option\OptionDefinition;
use App\Service\Admin\Option\OptionProviderInterface;

use function Symfony\Component\Translation\t;

#[AsOptionProvider]
final class SeoOptions implements OptionProviderInterface
{
    /**
     * Identifiant de la catégorie
     * @var string
     */
    public const string CATEGORY = 'seo';

    /**
     * @return OptionCategory[]
     */
    public function getCategories(): array
    {
        return [
            new OptionCategory(
                self::CATEGORY,
                OptionScope::SYSTEM,
                t('option_system.category.seo.title', domain: 'option_system'),
                t('option_system.category.seo.description', domain: 'option_system'),
                'search',
                40,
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
                key: SystemOption::ROBOTS_NOINDEX,
                category: self::CATEGORY,
                position: 10,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.robots_noindex.label', domain: 'option_system'),
                default: false,
                help: t('option_system.option.robots_noindex.help', domain: 'option_system'),
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::ROBOTS_NOFOLLOW,
                category: self::CATEGORY,
                position: 20,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.robots_nofollow.label', domain: 'option_system'),
                default: false,
                help: t('option_system.option.robots_nofollow.help', domain: 'option_system'),
                public: true,
            ),
        ];
    }
}
