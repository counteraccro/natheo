<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de la catégorie Pied de page et réseaux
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
final class FooterOptions implements OptionProviderInterface
{
    /**
     * Identifiant de la catégorie
     * @var string
     */
    public const string CATEGORY = 'footer';

    /**
     * @return OptionCategory[]
     */
    public function getCategories(): array
    {
        return [
            new OptionCategory(
                self::CATEGORY,
                OptionScope::SYSTEM,
                t('option_system.category.footer.title', domain: 'option_system'),
                t('option_system.category.footer.description', domain: 'option_system'),
                'footer',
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
                key: SystemOption::FOOTER_TEXT,
                category: self::CATEGORY,
                position: 10,
                type: OptionType::TEXTAREA,
                label: t('option_system.option.footer_text.label', domain: 'option_system'),
                help: t('option_system.option.footer_text.help', domain: 'option_system'),
                placeholder: t('option_system.option.footer_text.placeholder', domain: 'option_system'),
                translatable: true,
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::SOCIAL_GITHUB_URL,
                category: self::CATEGORY,
                position: 20,
                type: OptionType::URL,
                label: t('option_system.option.social_github_url.label', domain: 'option_system'),
                help: t('option_system.option.social_github_url.help', domain: 'option_system'),
                placeholder: t('option_system.option.social_github_url.placeholder', domain: 'option_system'),
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::SOCIAL_LINKEDIN_URL,
                category: self::CATEGORY,
                position: 30,
                type: OptionType::URL,
                label: t('option_system.option.social_linkedin_url.label', domain: 'option_system'),
                placeholder: t('option_system.option.social_linkedin_url.placeholder', domain: 'option_system'),
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::SOCIAL_YOUTUBE_URL,
                category: self::CATEGORY,
                position: 40,
                type: OptionType::URL,
                label: t('option_system.option.social_youtube_url.label', domain: 'option_system'),
                placeholder: t('option_system.option.social_youtube_url.placeholder', domain: 'option_system'),
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::SOCIAL_X_URL,
                category: self::CATEGORY,
                position: 50,
                type: OptionType::URL,
                label: t('option_system.option.social_x_url.label', domain: 'option_system'),
                placeholder: t('option_system.option.social_x_url.placeholder', domain: 'option_system'),
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::SOCIAL_FACEBOOK_URL,
                category: self::CATEGORY,
                position: 60,
                type: OptionType::URL,
                label: t('option_system.option.social_facebook_url.label', domain: 'option_system'),
                placeholder: t('option_system.option.social_facebook_url.placeholder', domain: 'option_system'),
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::SOCIAL_INSTAGRAM_URL,
                category: self::CATEGORY,
                position: 70,
                type: OptionType::URL,
                label: t('option_system.option.social_instagram_url.label', domain: 'option_system'),
                placeholder: t('option_system.option.social_instagram_url.placeholder', domain: 'option_system'),
                public: true,
            ),
            new OptionDefinition(
                key: SystemOption::SOCIAL_TIKTOK_URL,
                category: self::CATEGORY,
                position: 80,
                type: OptionType::URL,
                label: t('option_system.option.social_tiktok_url.label', domain: 'option_system'),
                placeholder: t('option_system.option.social_tiktok_url.placeholder', domain: 'option_system'),
                public: true,
            ),
        ];
    }
}
