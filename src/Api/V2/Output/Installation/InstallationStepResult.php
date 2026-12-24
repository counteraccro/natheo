<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Étape de l'installation terminée
 */

namespace App\Api\V2\Output\Installation;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Installation\InstallationStep;

final readonly class InstallationStepResult
{
    /**
     * @param string $step slug de InstallationStep
     * @param string|null $token jeton à envoyer dans X-Installation-Token : celui des étapes suivantes après
     *     configuration, celui de GET /installation/worker après finish, null sinon
     */
    public function __construct(
        #[
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => InstallationStep::class],
            ),
        ]
        public string $step,
        #[ApiProperty(required: true)] public ?string $token = null,
    ) {}
}
