<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fixture des traductions modifiées depuis le back-office
 */

namespace App\Tests\Helper\Fixtures\System;

use App\Entity\Admin\System\TranslationOverride;

trait TranslationOverrideFixturesTrait
{
    /**
     * Création d'une traduction modifiée, par défaut le message tag.error.not_found en anglais
     * @param array $customData
     * @param bool $persist
     * @return TranslationOverride
     */
    public function createTranslationOverride(array $customData = [], bool $persist = true): TranslationOverride
    {
        $data = [
            'domain' => 'tag',
            'locale' => 'en',
            'key' => 'tag.error.not_found',
            'value' => 'This tag is gone.',
        ];
        $override = $this->initEntity(TranslationOverride::class, array_merge($data, $customData));

        if ($persist) {
            $this->persistAndFlush($override);
        }
        return $override;
    }
}
