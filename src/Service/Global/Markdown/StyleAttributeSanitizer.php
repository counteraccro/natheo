<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre de l'attribut style des textes : ni positionnement par-dessus la page, ni ressource externe
 */

namespace App\Service\Global\Markdown;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

final class StyleAttributeSanitizer implements AttributeSanitizerInterface
{
    /**
     * Échappement, bloc ou commentaire, qui pourraient masquer une déclaration refusée
     * @var string
     */
    private const string OBFUSCATED = '#[\\\\{}]|/\*#';

    /**
     * Déclaration refusée
     * @var string
     */
    private const string FORBIDDEN = '#(?<![\w-])position\s*:|(?:url|src|image|image-set)\s*\(#i';

    /**
     * @return string[]|null
     */
    public function getSupportedElements(): ?array
    {
        return null;
    }

    /**
     * @return string[]|null
     */
    public function getSupportedAttributes(): ?array
    {
        return ['style'];
    }

    /**
     * @param string $element
     * @param string $attribute
     * @param string $value
     * @param HtmlSanitizerConfig $config
     * @return string|null null quand l'attribut est retiré
     */
    public function sanitizeAttribute(
        string $element,
        string $attribute,
        string $value,
        HtmlSanitizerConfig $config,
    ): ?string {
        if (preg_match(self::OBFUSCATED, $value)) {
            return null;
        }
        if (!preg_match(self::FORBIDDEN, $value)) {
            return $value;
        }
        $kept = array_filter(
            explode(';', $value),
            fn(string $declaration) => trim($declaration) !== '' && !preg_match(self::FORBIDDEN, $declaration),
        );
        return $kept === [] ? null : trim(implode(';', $kept));
    }
}
