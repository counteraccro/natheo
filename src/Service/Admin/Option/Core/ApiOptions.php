<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de la catégorie API, réservées au super administrateur
 */

namespace App\Service\Admin\Option\Core;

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
final class ApiOptions implements OptionProviderInterface
{
    /**
     * Identifiant de la catégorie
     * @var string
     */
    public const string CATEGORY = 'api';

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
                t('option_system.category.api.title', domain: 'option_system'),
                t('option_system.category.api.description', domain: 'option_system'),
                'key',
                100,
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
                key: SystemOption::API_OPEN,
                category: self::CATEGORY,
                position: 10,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.api_open.label', domain: 'option_system'),
                default: true,
                help: t('option_system.option.api_open.help', domain: 'option_system'),
                role: self::SUPER_ADMIN,
            ),
            new OptionDefinition(
                key: SystemOption::USER_SESSION_LIFETIME,
                category: self::CATEGORY,
                position: 20,
                type: OptionType::CHOICE,
                label: t('option_system.option.user_session_lifetime.label', domain: 'option_system'),
                default: '10080',
                help: t('option_system.option.user_session_lifetime.help', domain: 'option_system'),
                choices: self::sessionLifetimes(),
                role: self::SUPER_ADMIN,
            ),
            new OptionDefinition(
                key: SystemOption::FRONT_API_TOKEN,
                category: self::CATEGORY,
                position: 30,
                type: OptionType::TEXT,
                label: t('option_system.option.front_api_token.label', domain: 'option_system'),
                help: t('option_system.option.front_api_token.help', domain: 'option_system'),
                placeholder: t('option_system.option.front_api_token.placeholder', domain: 'option_system'),
                role: self::SUPER_ADMIN,
            ),
        ];
    }

    /**
     * Durées des sessions d'API, indexées par nombre de minutes
     * @return array<string, TranslatableMessage>
     */
    private static function sessionLifetimes(): array
    {
        return [
            '1440' => t('option_system.option.user_session_lifetime.one_day', domain: 'option_system'),
            '10080' => t('option_system.option.user_session_lifetime.seven_days', domain: 'option_system'),
            '43200' => t('option_system.option.user_session_lifetime.thirty_days', domain: 'option_system'),
        ];
    }
}
