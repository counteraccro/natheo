<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Nombre de pages qui affichent un contenu, en ligne ou dans leur brouillon
 */

namespace App\Repository\Trait;

use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageContent;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Enum\Admin\Content\Page\PageContentType;

trait PageUsageQueryTrait
{
    /**
     * Sous-requête DQL du nombre de pages dont un bloc, ou un bloc du brouillon, affiche un contenu. Une page compte
     * une seule fois
     * @param PageContentType $type type dont le slug nomme l'identifiant dans le contenu d'un bloc de brouillon
     * @param string $id expression DQL de l'identifiant du contenu
     * @return string
     */
    private function getPageCountDql(PageContentType $type, string $id): string
    {
        $draftConditions = [];
        // MariaDB garde le JSON sans espace, MySQL et PostgreSQL en ajoutent une après les deux-points
        foreach ([':', ': '] as $separator) {
            foreach ([',', '}'] as $end) {
                $draftConditions[] = sprintf(
                    'JSON_TEXT(usage_draft.data) LIKE CONCAT(\'%%"%s"%s\', %s, \'%s%%\')',
                    $type->getSlug(),
                    $separator,
                    $id,
                    $end,
                );
            }
        }

        return sprintf(
            '(SELECT COUNT(usage_page.id) FROM %s usage_page' .
                ' WHERE EXISTS (SELECT usage_content.id FROM %s usage_content' .
                ' WHERE usage_content.page = usage_page AND usage_content.type = %d AND usage_content.typeId = %s)' .
                ' OR EXISTS (SELECT usage_draft.id FROM %s usage_draft' .
                ' WHERE usage_draft.page = usage_page AND (%s)))',
            Page::class,
            PageContent::class,
            $type->value,
            $id,
            PageDraft::class,
            implode(' OR ', $draftConditions),
        );
    }
}
