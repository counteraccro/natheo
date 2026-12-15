<?php

declare(strict_types=1);
/**
 * Conversion d'une requête du gestionnaire SQL en ressource d'administration
 * @author Gourdon Aymeric
 * @version 1.1
 */

namespace App\Api\V2\Mapper\Admin\Tools\SqlQuery;

use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Tools\SqlQuery\AdminSqlQuery;
use App\Entity\Admin\Tools\SqlManager;

final readonly class AdminSqlQueryMapper
{
    /**
     * Ressource d'un élément, auteur lu sur l'entité
     * @param SqlManager $sqlManager
     * @param Permissions $permissions
     * @return AdminSqlQuery
     */
    public function map(SqlManager $sqlManager, Permissions $permissions): AdminSqlQuery
    {
        $user = $sqlManager->getUser();
        $author = $user === null ? null : new AdminAuthor((int) $user->getId(), (string) $user->getLogin());
        return $this->mapSummary($sqlManager, $author, $permissions);
    }

    /**
     * Ressource d'une collection, auteur lu par la requête
     * @param SqlManager $sqlManager
     * @param AdminAuthor|null $author
     * @param Permissions $permissions
     * @return AdminSqlQuery
     */
    public function mapSummary(SqlManager $sqlManager, ?AdminAuthor $author, Permissions $permissions): AdminSqlQuery
    {
        $resource = new AdminSqlQuery();
        $resource->id = (int) $sqlManager->getId();
        $resource->name = (string) $sqlManager->getName();
        $resource->query = (string) $sqlManager->getQuery();
        $resource->disabled = (bool) $sqlManager->isDisabled();
        $resource->author = $author;
        $resource->createdAt = $sqlManager->getCreatedAt()?->format(\DateTimeInterface::ATOM);
        $resource->updatedAt = $sqlManager->getUpdatedAt()?->format(\DateTimeInterface::ATOM);
        $resource->permissions = $permissions;
        return $resource;
    }
}
