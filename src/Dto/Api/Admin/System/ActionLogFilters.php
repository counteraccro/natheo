<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtres propres à la collection du journal des actions, null pour ne pas filtrer
 */

namespace App\Dto\Api\Admin\System;

final readonly class ActionLogFilters
{
    /**
     * @param int|null $userId auteur de l'action
     * @param string|null $module
     * @param string|null $action
     * @param string|null $resource ressource de l'API (shortName)
     * @param string|null $resourceId
     * @param \DateTimeImmutable|null $from premier jour inclus
     * @param \DateTimeImmutable|null $to dernier jour inclus
     */
    public function __construct(
        public ?int $userId = null,
        public ?string $module = null,
        public ?string $action = null,
        public ?string $resource = null,
        public ?string $resourceId = null,
        public ?\DateTimeImmutable $from = null,
        public ?\DateTimeImmutable $to = null,
    ) {}
}
