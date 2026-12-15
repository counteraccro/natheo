<?php

declare(strict_types=1);
/**
 * Entrée de la modification d'une requête du gestionnaire SQL, un champ absent reste inchangé
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Input\Admin\Tools\SqlQuery;

use App\Api\V2\Input\Admin\StatusInputInterface;
use App\Api\V2\Validator\Admin\Tools\SqlQuery\ValidSqlQueryInput;
use App\Entity\Admin\Tools\SqlManager;
use Symfony\Component\Validator\Constraints as Assert;

#[ValidSqlQueryInput]
final class UpdateSqlQueryInput implements StatusInputInterface
{
    #[Assert\NotBlank(allowNull: true, normalizer: 'trim')]
    #[Assert\Length(max: SqlManager::NAME_MAX_LENGTH)]
    public ?string $name = null;

    /**
     * Requête de lecture : SELECT, WITH, SHOW, DESCRIBE, DESC ou EXPLAIN, une instruction
     */
    #[Assert\NotBlank(allowNull: true)]
    #[Assert\Length(max: SqlManager::QUERY_MAX_LENGTH)]
    public ?string $query = null;

    public ?bool $disabled = null;

    /**
     * @return bool|null
     */
    public function getDisabled(): ?bool
    {
        return $this->disabled;
    }

    /**
     * Vrai quand seul le statut est modifié
     * @return bool
     */
    public function isStatusOnly(): bool
    {
        return $this->disabled !== null && $this->name === null && $this->query === null;
    }
}
