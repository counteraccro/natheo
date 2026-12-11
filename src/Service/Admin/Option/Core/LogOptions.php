<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de la catégorie Journal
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
final class LogOptions implements OptionProviderInterface
{
    /**
     * Identifiant de la catégorie
     * @var string
     */
    public const string CATEGORY = 'log';

    /**
     * Rôle des options qu'un administrateur ne voit pas
     * @var string
     */
    private const string SUPER_ADMIN = 'ROLE_SUPER_ADMIN';

    /**
     * @return OptionCategory[]
     */
    public function getCategories(): array
    {
        return [
            new OptionCategory(
                self::CATEGORY,
                OptionScope::SYSTEM,
                t('option_system.category.log.title', domain: 'option_system'),
                t('option_system.category.log.description', domain: 'option_system'),
                'journal',
                110,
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
                key: SystemOption::LOG_DATABASE_CHANGES,
                category: self::CATEGORY,
                position: 10,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.log_database_changes.label', domain: 'option_system'),
                default: true,
                help: t('option_system.option.log_database_changes.help', domain: 'option_system'),
                role: self::SUPER_ADMIN,
            ),
        ];
    }
}
