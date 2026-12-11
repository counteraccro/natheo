<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de la catégorie Commentaires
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

use function Symfony\Component\Translation\t;

#[AsOptionProvider]
final class CommentOptions implements OptionProviderInterface
{
    /**
     * Identifiant de la catégorie
     * @var string
     */
    public const string CATEGORY = 'comment';

    /**
     * @return OptionCategory[]
     */
    public function getCategories(): array
    {
        return [
            new OptionCategory(
                self::CATEGORY,
                OptionScope::SYSTEM,
                t('option_system.category.comment.title', domain: 'option_system'),
                t('option_system.category.comment.description', domain: 'option_system'),
                'message',
                80,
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
                key: SystemOption::COMMENTS_OPEN,
                category: self::CATEGORY,
                position: 10,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.comments_open.label', domain: 'option_system'),
                default: true,
                help: t('option_system.option.comments_open.help', domain: 'option_system'),
                public: true,
                module: CoreModuleId::COMMENT->value,
            ),
            new OptionDefinition(
                key: SystemOption::COMMENT_MODERATION,
                category: self::CATEGORY,
                position: 20,
                type: OptionType::BOOLEAN,
                label: t('option_system.option.comment_moderation.label', domain: 'option_system'),
                default: true,
                help: t('option_system.option.comment_moderation.help', domain: 'option_system'),
                module: CoreModuleId::COMMENT->value,
            ),
        ];
    }
}
