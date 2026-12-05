<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Actions de publication permises à l'utilisateur sur une page, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageCan
{
    /**
     * @param bool $publish publier sans validation
     * @param bool $submit soumettre à la validation
     * @param bool $validate valider ou refuser la soumission en attente
     */
    public function __construct(
        #[Groups(['admin_page:read'])] #[ApiProperty(required: true)] public bool $publish,
        #[Groups(['admin_page:read'])] #[ApiProperty(required: true)] public bool $submit,
        #[Groups(['admin_page:read'])] #[ApiProperty(required: true)] public bool $validate,
    ) {}
}
