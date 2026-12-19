<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Réglages du site à installer
 */

namespace App\Api\V2\Input\Installation;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Validator\SupportedLocale;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Translation\TranslatableMessage;

final class InstallationSiteInput
{
    #[ApiProperty(required: true)]
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 255)]
    public string $name = '';

    /**
     * Langue par défaut du site
     */
    #[ApiProperty(required: true)]
    #[Assert\NotBlank]
    #[SupportedLocale(new TranslatableMessage('installation.error.locale', domain: 'installation'))]
    public string $locale = '';

    /**
     * Adresse publique du site, avec http:// ou https://
     */
    #[ApiProperty(required: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[Assert\Url(requireTld: false)]
    public string $address = '';
}
