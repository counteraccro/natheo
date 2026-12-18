<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données enregistrées dans la base créée
 */

namespace App\Api\V2\Input\Installation;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

final class InstallationDataInput
{
    #[ApiProperty(required: true)]
    #[Assert\NotNull]
    #[Assert\Valid]
    public ?InstallationSiteInput $site = null;

    #[ApiProperty(required: true)]
    #[Assert\NotNull]
    #[Assert\Valid]
    public ?InstallationAccountInput $account = null;
}
