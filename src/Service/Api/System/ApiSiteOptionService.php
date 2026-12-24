<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.2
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
