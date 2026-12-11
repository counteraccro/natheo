<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de la catégorie Médiathèque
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
final class MediaOptions implements OptionProviderInterface
{
    /**
     * Identifiant de la catégorie
     * @var string
     */
    public const string CATEGORY = 'media';

    /**
     * @return OptionCategory[]
     */
    public function getCategories(): array
    {
        return [
            new OptionCategory(
                self::CATEGORY,
                OptionScope::SYSTEM,
                t('option_system.category.media.title', domain: 'option_system'),
                t('option_system.category.media.description', domain: 'option_system'),
                'image',
                90,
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
                key: SystemOption::MEDIA_PATH,
                category: self::CATEGORY,
                position: 10,
                type: OptionType::TEXT,
                label: t('option_system.option.media_path.label', domain: 'option_system'),
                default: 'natheotheque',
                help: t('option_system.option.media_path.help', domain: 'option_system'),
                required: true,
                readOnly: true,
            ),
            new OptionDefinition(
                key: SystemOption::MEDIA_URL,
                category: self::CATEGORY,
                position: 20,
                type: OptionType::URL,
                label: t('option_system.option.media_url.label', domain: 'option_system'),
                help: t('option_system.option.media_url.help', domain: 'option_system'),
                placeholder: t('option_system.option.media_url.placeholder', domain: 'option_system'),
                readOnly: true,
            ),
            new OptionDefinition(
                key: SystemOption::MEDIA_VIDEO_MAX_SIZE,
                category: self::CATEGORY,
                position: 30,
                type: OptionType::CHOICE,
                label: t('option_system.option.media_video_max_size.label', domain: 'option_system'),
                default: '200',
                help: t('option_system.option.media_video_max_size.help', domain: 'option_system'),
                choices: self::megabytes([50, 100, 200, 500, 1000]),
            ),
        ];
    }

    /**
     * Tailles en mégaoctets, indexées par taille
     * @param int[] $sizes
     * @return array<string, TranslatableMessage>
     */
    private static function megabytes(array $sizes): array
    {
        $choices = [];
        foreach ($sizes as $size) {
            $choices[(string) $size] = t(
                'option_system.option.media_video_max_size.megabytes',
                ['size' => $size],
                'option_system',
            );
        }
        return $choices;
    }
}
