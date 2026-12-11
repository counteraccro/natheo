<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de la catégorie Scripts et consentement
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
final class ScriptOptions implements OptionProviderInterface
{
    /**
     * Identifiant de la catégorie
     * @var string
     */
    public const string CATEGORY = 'scripts';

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
                t('option_system.category.scripts.title', domain: 'option_system'),
                t('option_system.category.scripts.description', domain: 'option_system'),
                'code',
                30,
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
                key: SystemOption::SCRIPT_HEAD,
                category: self::CATEGORY,
                position: 10,
                type: OptionType::CODE,
                label: t('option_system.option.script_head.label', domain: 'option_system'),
                help: t('option_system.option.script_head.help', domain: 'option_system'),
                placeholder: t('option_system.option.script_head.placeholder', domain: 'option_system'),
                role: self::SUPER_ADMIN,
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::SCRIPT_BODY_START,
                category: self::CATEGORY,
                position: 20,
                type: OptionType::CODE,
                label: t('option_system.option.script_body_start.label', domain: 'option_system'),
                help: t('option_system.option.script_body_start.help', domain: 'option_system'),
                placeholder: t('option_system.option.script_body_start.placeholder', domain: 'option_system'),
                role: self::SUPER_ADMIN,
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::SCRIPT_BODY_END,
                category: self::CATEGORY,
                position: 30,
                type: OptionType::CODE,
                label: t('option_system.option.script_body_end.label', domain: 'option_system'),
                help: t('option_system.option.script_body_end.help', domain: 'option_system'),
                placeholder: t('option_system.option.script_body_end.placeholder', domain: 'option_system'),
                role: self::SUPER_ADMIN,
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::CONSENT_ENABLED,
                category: self::CATEGORY,
                position: 40,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.consent_enabled.label', domain: 'option_system'),
                default: false,
                help: t('option_system.option.consent_enabled.help', domain: 'option_system'),
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::CONSENT_RESET_AT,
                category: self::CATEGORY,
                position: 50,
                type: OptionType::DATETIME,
                label: t('option_system.option.consent_reset_at.label', domain: 'option_system'),
                help: t('option_system.option.consent_reset_at.help', domain: 'option_system'),
                readOnly: true,
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::CONSENT_TEXT,
                category: self::CATEGORY,
                position: 60,
                type: OptionType::TEXTAREA,
                label: t('option_system.option.consent_text.label', domain: 'option_system'),
                help: t('option_system.option.consent_text.help', domain: 'option_system'),
                placeholder: t('option_system.option.consent_text.placeholder', domain: 'option_system'),
                translatable: true,
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::CONSENT_ACCEPT_LABEL,
                category: self::CATEGORY,
                position: 70,
                type: OptionType::TEXT,
                label: t('option_system.option.consent_accept_label.label', domain: 'option_system'),
                placeholder: t('option_system.option.consent_accept_label.placeholder', domain: 'option_system'),
                translatable: true,
                emptyFallback: true,
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::CONSENT_REFUSE_LABEL,
                category: self::CATEGORY,
                position: 80,
                type: OptionType::TEXT,
                label: t('option_system.option.consent_refuse_label.label', domain: 'option_system'),
                placeholder: t('option_system.option.consent_refuse_label.placeholder', domain: 'option_system'),
                translatable: true,
                emptyFallback: true,
                public: true,
            ),
        ];
    }
}
