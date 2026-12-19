<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Adresses d'une page sur le site public dans une langue, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageLink
{
    /**
     * @param string $locale
     * @param string|null $url adresse en ligne, null pour une page jamais publiée
     * @param string $preview adresse de l'aperçu, brouillon compris
     */
    public function __construct(
        #[Groups(['admin_page:read'])] #[ApiProperty(required: true)] public string $locale,
        #[Groups(['admin_page:read'])] #[ApiProperty(required: true)] public ?string $url,
        #[Groups(['admin_page:read'])] #[ApiProperty(required: true)] public string $preview,
    ) {}
}
