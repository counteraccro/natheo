<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Objet et texte Markdown d'un email dans une langue
 */

namespace App\Api\V2\Output\Admin\System\Mail;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminMailTranslation
{
    /**
     * Groupe de sérialisation
     * @var string
     */
    public const string GROUP = 'admin:mail_translation';

    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $locale,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $title,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $content,
    ) {}
}
