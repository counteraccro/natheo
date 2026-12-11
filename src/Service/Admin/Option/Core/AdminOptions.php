<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de la catégorie Back-office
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
final class AdminOptions implements OptionProviderInterface
{
    /**
     * Identifiant de la catégorie
     * @var string
     */
    public const string CATEGORY = 'admin';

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
                t('option_system.category.admin.title', domain: 'option_system'),
                t('option_system.category.admin.description', domain: 'option_system'),
                'sliders',
                50,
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
                key: SystemOption::CONFIRM_LEAVE_FORM,
                category: self::CATEGORY,
                position: 10,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.confirm_leave_form.label', domain: 'option_system'),
                default: true,
                help: t('option_system.option.confirm_leave_form.help', domain: 'option_system'),
            ),
            new OptionDefinition(
                key: SystemOption::PAGE_VALIDATION,
                category: self::CATEGORY,
                position: 20,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.page_validation.label', domain: 'option_system'),
                default: false,
                help: t('option_system.option.page_validation.help', domain: 'option_system'),
            ),
            new OptionDefinition(
                key: SystemOption::ITEMS_PER_PAGE,
                category: self::CATEGORY,
                position: 30,
                type: OptionType::CHOICE,
                label: t('option_system.option.items_per_page.label', domain: 'option_system'),
                default: '20',
                help: t('option_system.option.items_per_page.help', domain: 'option_system'),
                choices: self::itemsPerPage(),
            ),
            new OptionDefinition(
                key: SystemOption::DATA_DELETION,
                category: self::CATEGORY,
                position: 40,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.data_deletion.label', domain: 'option_system'),
                default: false,
                help: t('option_system.option.data_deletion.help', domain: 'option_system'),
                role: self::SUPER_ADMIN,
            ),
            new OptionDefinition(
                key: SystemOption::USER_DELETION_ANONYMIZE,
                category: self::CATEGORY,
                position: 50,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.user_deletion_anonymize.label', domain: 'option_system'),
                default: true,
                help: t('option_system.option.user_deletion_anonymize.help', domain: 'option_system'),
                role: self::SUPER_ADMIN,
            ),
        ];
    }

    /**
     * Nombres d'éléments par page proposés, partagés avec l'option de l'utilisateur
     * @return array<string, string>
     */
    public static function itemsPerPage(): array
    {
        $choices = [];
        foreach ([5, 10, 20, 50, 100] as $count) {
            $choices[(string) $count] = (string) $count;
        }
        return $choices;
    }
}
