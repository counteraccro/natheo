<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Résultat du test des accès à une base de données
 */

namespace App\Service\Api\Installation;

use App\Enum\Installation\DatabaseStatus;

final readonly class DatabaseInspection
{
    /**
     * @param DatabaseStatus $status
     * @param string|null $label système et version affichés (MariaDB 10.11.2), null sans connexion au serveur
     * @param string|null $serverVersion version au format de serverVersion (10.11.2-MariaDB), null sans connexion
     */
    public function __construct(
        public DatabaseStatus $status,
        public ?string $label = null,
        public ?string $serverVersion = null,
    ) {}
}
