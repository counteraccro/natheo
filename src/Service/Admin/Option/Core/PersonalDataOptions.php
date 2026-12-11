<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de l'utilisateur de la catégorie Mes données personnelles
 */

namespace App\Service\Admin\Option\Core;

use App\Enum\Admin\System\Option\OptionScope;
use App\Enum\Admin\System\Option\OptionType;
use App\Enum\Admin\System\Option\PersonalDataRender;
use App\Enum\Admin\System\Option\UserOption;
use App\Service\Admin\Option\AsOptionProvider;
use App\Service\Admin\Option\OptionCategory;
use App\Service\Admin\Option\OptionDefinition;
use App\Service\Admin\Option\OptionProviderInterface;

use function Symfony\Component\Translation\t;

#[AsOptionProvider]
final class PersonalDataOptions implements OptionProviderInterface
{
    /**
     * Identifiant de la catégorie
     * @var string
     */
    public const string CATEGORY = 'personal_data';

    /**
     * @return OptionCategory[]
     */
    public function getCategories(): array
    {
        return [
            new OptionCategory(
                self::CATEGORY,
                OptionScope::USER,
                t('user.option_category.personal_data.title', domain: 'user'),
                t('user.option_category.personal_data.description', domain: 'user'),
                'user-circle',
                20,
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
                key: UserOption::NAME_DISPLAY,
                category: self::CATEGORY,
                position: 10,
                type: OptionType::CHOICE,
                label: t('user.option.name_display.label', domain: 'user'),
                default: PersonalDataRender::default()->value,
                help: t('user.option.name_display.help', domain: 'user'),
                choices: [
                    PersonalDataRender::NAME->value => t('user.option.name_display.name', domain: 'user'),
                    PersonalDataRender::LOGIN->value => t('user.option.name_display.login', domain: 'user'),
                    PersonalDataRender::EMAIL->value => t('user.option.name_display.email', domain: 'user'),
                    PersonalDataRender::ANONYMOUS->value => t('user.option.name_display.anonymous', domain: 'user'),
                ],
            ),
        ];
    }
}
