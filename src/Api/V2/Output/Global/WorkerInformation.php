<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * État de la commande messenger:consume async
 */

namespace App\Api\V2\Output\Global;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\System\Information\WorkerState;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class WorkerInformation
{
    /**
     * @param string $state slug de WorkerState
     * @param \DateTimeImmutable|null $lastSeenAt dernier signe de vie, null si la commande n'a jamais été lancée
     * @param bool $visitTasks vrai quand les visites traitent les tâches si la commande ne tourne pas
     */
    public function __construct(
        #[
            Groups(['admin_system_information:read']),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => WorkerState::class],
            ),
        ]
        public string $state,
        #[
            Groups(['admin_system_information:read']),
            ApiProperty(required: true),
        ]
        public ?\DateTimeImmutable $lastSeenAt,
        #[Groups(['admin_system_information:read']), ApiProperty(required: true)] public bool $visitTasks,
    ) {}
}
