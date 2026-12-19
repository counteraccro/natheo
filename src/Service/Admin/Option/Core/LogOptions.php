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
use App\Enum\Admin\System\User\Role;
use App\Service\Admin\Option\AsOptionProvider;
use App\Service\Admin\Option\OptionCategory;
use App\Service\Admin\Option\OptionDefinition;
use App\Service\Admin\Option\OptionProviderInterface;
use Symfony\Component\Translation\TranslatableMessage;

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
                role: Role::SUPER_ADMIN->value,
            ),
            new OptionDefinition(
                key: SystemOption::ACTION_LOG_PURGE_DAYS,
                category: self::CATEGORY,
                position: 20,
                type: OptionType::CHOICE,
                label: t('option_system.option.action_log_purge_days.label', domain: 'option_system'),
                default: '365',
                help: t('option_system.option.action_log_purge_days.help', domain: 'option_system'),
                choices: self::purgeDelays(),
                role: Role::SUPER_ADMIN->value,
            ),
            new OptionDefinition(
                key: SystemOption::BACKGROUND_TASK_PURGE_DAYS,
                category: self::CATEGORY,
                position: 30,
                type: OptionType::CHOICE,
                label: t('option_system.option.background_task_purge_days.label', domain: 'option_system'),
                default: '90',
                help: t('option_system.option.background_task_purge_days.help', domain: 'option_system'),
                choices: self::taskPurgeDelays(),
                role: Role::SUPER_ADMIN->value,
            ),
        ];
    }

    /**
     * Durées de conservation du journal des actions, indexées par nombre de jours, 0 pour illimitée
     * @return array<string, TranslatableMessage>
     */
    private static function purgeDelays(): array
    {
        return [
            '90' => t('option_system.option.action_log_purge_days.three_months', domain: 'option_system'),
            '180' => t('option_system.option.action_log_purge_days.six_months', domain: 'option_system'),
            '365' => t('option_system.option.action_log_purge_days.year', domain: 'option_system'),
            '730' => t('option_system.option.action_log_purge_days.two_years', domain: 'option_system'),
            '0' => t('option_system.option.action_log_purge_days.unlimited', domain: 'option_system'),
        ];
    }

    /**
     * Durées de conservation de l'historique des tâches, indexées par nombre de jours, 0 pour illimitée
     * @return array<string, TranslatableMessage>
     */
    private static function taskPurgeDelays(): array
    {
        return [
            '30' => t('option_system.option.background_task_purge_days.month', domain: 'option_system'),
            '90' => t('option_system.option.background_task_purge_days.three_months', domain: 'option_system'),
            '365' => t('option_system.option.background_task_purge_days.year', domain: 'option_system'),
            '0' => t('option_system.option.background_task_purge_days.unlimited', domain: 'option_system'),
        ];
    }
}
