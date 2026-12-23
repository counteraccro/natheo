<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de la catégorie Emails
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
final class MailOptions implements OptionProviderInterface
{
    /**
     * Identifiant de la catégorie
     * @var string
     */
    public const string CATEGORY = 'mail';

    /**
     * @return OptionCategory[]
     */
    public function getCategories(): array
    {
        return [
            new OptionCategory(
                self::CATEGORY,
                OptionScope::SYSTEM,
                t('option_system.category.mail.title', domain: 'option_system'),
                t('option_system.category.mail.description', domain: 'option_system'),
                'mail',
                60,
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
                key: SystemOption::MAIL_ENABLED,
                category: self::CATEGORY,
                position: 10,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.mail_enabled.label', domain: 'option_system'),
                default: true,
                help: t('option_system.option.mail_enabled.help', domain: 'option_system'),
            ),
            new OptionDefinition(
                key: SystemOption::MAIL_FROM,
                category: self::CATEGORY,
                position: 20,
                type: OptionType::EMAIL,
                label: t('option_system.option.mail_from.label', domain: 'option_system'),
                default: 'support@natheo.fr',
                help: t('option_system.option.mail_from.help', domain: 'option_system'),
                placeholder: t('option_system.option.mail_from.placeholder', domain: 'option_system'),
                required: true,
                role: Role::SUPER_ADMIN->value,
            ),
            new OptionDefinition(
                key: SystemOption::MAIL_REPLY_TO,
                category: self::CATEGORY,
                position: 30,
                type: OptionType::EMAIL,
                label: t('option_system.option.mail_reply_to.label', domain: 'option_system'),
                default: 'support@natheo.fr',
                help: t('option_system.option.mail_reply_to.help', domain: 'option_system'),
                placeholder: t('option_system.option.mail_reply_to.placeholder', domain: 'option_system'),
                required: true,
                role: Role::SUPER_ADMIN->value,
            ),
            new OptionDefinition(
                key: SystemOption::MAIL_SIGNATURE,
                category: self::CATEGORY,
                position: 40,
                type: OptionType::TEXTAREA,
                label: t('option_system.option.mail_signature.label', domain: 'option_system'),
                help: t('option_system.option.mail_signature.help', domain: 'option_system'),
                placeholder: t('option_system.option.mail_signature.placeholder', domain: 'option_system'),
                role: Role::SUPER_ADMIN->value,
            ),
            new OptionDefinition(
                key: SystemOption::PASSWORD_RESET_LIFETIME,
                category: self::CATEGORY,
                position: 50,
                type: OptionType::CHOICE,
                label: t('option_system.option.password_reset_lifetime.label', domain: 'option_system'),
                default: '20',
                help: t('option_system.option.password_reset_lifetime.help', domain: 'option_system'),
                choices: self::minutes([5, 10, 20, 30, 60]),
            ),
        ];
    }

    /**
     * Durées en minutes, indexées par nombre de minutes
     * @param int[] $durations
     * @return array<string, TranslatableMessage>
     */
    private static function minutes(array $durations): array
    {
        $choices = [];
        foreach ($durations as $minutes) {
            $choices[(string) $minutes] = t(
                'option_system.option.password_reset_lifetime.minutes',
                ['count' => $minutes],
                'option_system',
            );
        }
        return $choices;
    }
}
