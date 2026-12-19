<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Options système publiques, servies par l'API au site public
 */

namespace App\Service\Api\System;

use App\Enum\Admin\System\Option\OptionScope;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Option\OptionDefinition;
use App\Service\Admin\Option\OptionRegistry;
use App\Service\Admin\Option\SystemOptions;

final readonly class ApiSiteOptionService
{
    /**
     * Clés de l'API v1 et option correspondante
     * @var array<string, SystemOption>
     */
    private const array V1_KEYS = [
        'OS_SITE_NAME' => SystemOption::SITE_NAME,
        'OS_FRONT_SCRIPT_TOP' => SystemOption::SCRIPT_HEAD,
        'OS_FRONT_SCRIPT_START_BODY' => SystemOption::SCRIPT_BODY_START,
        'OS_FRONT_SCRIPT_END_BODY' => SystemOption::SCRIPT_BODY_END,
        'OS_OPEN_COMMENT' => SystemOption::COMMENTS_OPEN,
        'OS_ADRESSE_SITE' => SystemOption::SITE_ADDRESS,
        'OS_THEME_FRONT_SITE' => SystemOption::SITE_THEME,
        'OS_FRONT_FOOTER_TEXTE' => SystemOption::FOOTER_TEXT,
        'OS_FRONT_CONSENT_ENABLED' => SystemOption::CONSENT_ENABLED,
        'OS_FRONT_CONSENT_RESET_AT' => SystemOption::CONSENT_RESET_AT,
        'OS_FRONT_CONSENT_TEXT' => SystemOption::CONSENT_TEXT,
        'OS_FRONT_CONSENT_ACCEPT_LABEL' => SystemOption::CONSENT_ACCEPT_LABEL,
        'OS_FRONT_CONSENT_REFUSE_LABEL' => SystemOption::CONSENT_REFUSE_LABEL,
        'OS_FRONT_FOOTER_SOCIAL_FACEBOOK_URL' => SystemOption::SOCIAL_FACEBOOK_URL,
        'OS_FRONT_FOOTER_SOCIAL_INSTAGRAM_URL' => SystemOption::SOCIAL_INSTAGRAM_URL,
        'OS_FRONT_FOOTER_SOCIAL_GITHUB_URL' => SystemOption::SOCIAL_GITHUB_URL,
        'OS_FRONT_FOOTER_SOCIAL_TIKTOK_URL' => SystemOption::SOCIAL_TIKTOK_URL,
        'OS_FRONT_FOOTER_SOCIAL_LINKEDIN_URL' => SystemOption::SOCIAL_LINKEDIN_URL,
        'OS_FRONT_FOOTER_SOCIAL_YOUTUBE_URL' => SystemOption::SOCIAL_YOUTUBE_URL,
        'OS_FRONT_FOOTER_SOCIAL_X_URL' => SystemOption::SOCIAL_X_URL,
        'OS_FRONT_ROBOT_NO_INDEX' => SystemOption::ROBOTS_NOINDEX,
        'OS_FRONT_ROBOT_NO_FOLLOW' => SystemOption::ROBOTS_NOFOLLOW,
    ];

    public function __construct(private OptionRegistry $registry, private SystemOptions $systemOptions) {}

    /**
     * Options publiques, dans l'ordre du registre, texte dans la langue demandée pour une option traduisible
     * @param string|null $locale langue par défaut du site si null
     * @return list<array{key: string, value: bool|string}>
     */
    public function getPublicOptions(?string $locale): array
    {
        $options = [];
        foreach ($this->registry->getOptions(OptionScope::SYSTEM) as $definition) {
            if ($definition->public) {
                $options[] = $this->toPublicOption($definition, $locale);
            }
        }
        return $options;
    }

    /**
     * Option publique par sa clé, null si elle n'est pas exposée
     * @param string $key
     * @param string|null $locale
     * @return array{key: string, value: bool|string}|null
     */
    public function findPublicOption(string $key, ?string $locale): ?array
    {
        $definition = $this->registry->find(OptionScope::SYSTEM, $key);
        return $definition !== null && $definition->public ? $this->toPublicOption($definition, $locale) : null;
    }

    /**
     * Valeurs de l'API v1 indexées par ancienne clé, booléens en « 1 » ou « 0 »
     * @return array<string, string>
     */
    public function getV1Options(): array
    {
        return array_map(function (SystemOption $key) {
            $value = $this->systemOptions->get($key);
            return is_bool($value) ? ($value ? '1' : '0') : $value;
        }, self::V1_KEYS);
    }

    /**
     * @param OptionDefinition $definition
     * @param string|null $locale
     * @return array{key: string, value: bool|string}
     */
    private function toPublicOption(OptionDefinition $definition, ?string $locale): array
    {
        return [
            'key' => $definition->getId(),
            'value' => $definition->translatable
                ? $this->systemOptions->translated($definition->key, $locale)
                : $this->systemOptions->get($definition->key),
        ];
    }
}
