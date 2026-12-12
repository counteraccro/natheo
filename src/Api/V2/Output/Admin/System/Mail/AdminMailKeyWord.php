<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Mot-clé d'un email : clé écrite [[clé]] dans le texte et son libellé
 */

namespace App\Api\V2\Output\Admin\System\Mail;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminMailKeyWord
{
    /**
     * Groupe de sérialisation
     * @var string
     */
    public const string GROUP = 'admin:mail_key_word';

    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $key,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $label,
    ) {}
}
