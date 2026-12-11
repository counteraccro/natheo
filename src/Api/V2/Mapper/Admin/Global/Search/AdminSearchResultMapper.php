<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'une ligne de la recherche globale en ressource
 */

namespace App\Api\V2\Mapper\Admin\Global\Search;

use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Resource\Admin\Global\Search\AdminSearchResult;
use App\Enum\Admin\Global\GlobalSearchEntity;

final readonly class AdminSearchResultMapper
{
    /**
     * @param GlobalSearchEntity $type
     * @param array<string, mixed> $row ligne de getAdminSearchResults() du dépôt du type
     * @param string[] $excerpts
     * @param string|null $image
     * @param string|null $publicUrl
     * @return AdminSearchResult
     */
    public function map(
        GlobalSearchEntity $type,
        array $row,
        array $excerpts,
        ?string $image,
        ?string $publicUrl,
    ): AdminSearchResult {
        $authorId = $row['authorId'] ?? null;
        return new AdminSearchResult(
            $type->getSlug(),
            (int) $row['id'],
            (string) $row['title'],
            $excerpts,
            $authorId === null ? null : new AdminAuthor((int) $authorId, (string) $row['authorLogin']),
            $image,
            $this->formatDate($row['createdAt'] ?? null),
            $this->formatDate($row['updatedAt'] ?? null),
            $publicUrl,
        );
    }

    /**
     * @param \DateTimeInterface|null $date
     * @return string|null
     */
    private function formatDate(?\DateTimeInterface $date): ?string
    {
        return $date?->format(\DateTimeInterface::ATOM);
    }
}
