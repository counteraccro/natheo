<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de la catégorie Notifications
 */

namespace App\Service\Admin\Option\Core;

use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\System\Option\OptionScope;
use App\Enum\Admin\System\Option\OptionType;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Option\AsOptionProvider;
use App\Service\Admin\Option\OptionCategory;
use App\Service\Admin\Option\OptionDefinition;
use App\Service\Admin\Option\OptionProviderInterface;
use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

#[AsOptionProvider]
final class NotificationOptions implements OptionProviderInterface
{
    /**
     * Identifiant de la catégorie
     * @var string
     */
    public const string CATEGORY = 'notification';

    /**
     * @return OptionCategory[]
     */
    public function getCategories(): array
    {
        return [
            new OptionCategory(
                self::CATEGORY,
                OptionScope::SYSTEM,
                t('option_system.category.notification.title', domain: 'option_system'),
                t('option_system.category.notification.description', domain: 'option_system'),
                'bell',
                70,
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
                key: SystemOption::NOTIFICATIONS_ENABLED,
                category: self::CATEGORY,
                position: 10,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.notifications_enabled.label', domain: 'option_system'),
                default: true,
                help: t('option_system.option.notifications_enabled.help', domain: 'option_system'),
                module: CoreModuleId::NOTIFICATION->value,
            ),
            new OptionDefinition(
                key: SystemOption::NOTIFICATION_PURGE_DAYS,
                category: self::CATEGORY,
                position: 20,
                type: OptionType::CHOICE,
                label: t('option_system.option.notification_purge_days.label', domain: 'option_system'),
                default: '30',
                help: t('option_system.option.notification_purge_days.help', domain: 'option_system'),
                choices: self::purgeDelays(),
                module: CoreModuleId::NOTIFICATION->value,
            ),
        ];
    }

    /**
     * Délais de suppression des notifications lues, indexés par nombre de jours
     * @return array<string, TranslatableMessage>
     */
    private static function purgeDelays(): array
    {
        return [
            '7' => t('option_system.option.notification_purge_days.week', domain: 'option_system'),
            '30' => t('option_system.option.notification_purge_days.month', domain: 'option_system'),
            '90' => t('option_system.option.notification_purge_days.three_months', domain: 'option_system'),
            '180' => t('option_system.option.notification_purge_days.six_months', domain: 'option_system'),
            '365' => t('option_system.option.notification_purge_days.year', domain: 'option_system'),
        ];
    }
}
