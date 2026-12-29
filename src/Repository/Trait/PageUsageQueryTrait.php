<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.2
 * Nombre de pages qui utilisent un contenu, en ligne ou dans leur brouillon
 */

namespace App\Repository\Trait;

use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageContent;
use App\Entity\Admin\Content\Page\PageContentTranslation;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Enum\Admin\Content\Page\PageContentType;

trait PageUsageQueryTrait
{
    /**
     * Sous-requête DQL du nombre de pages dont un bloc, ou un bloc du brouillon, affiche un contenu, seul ou cité par
     * un texte. Une page compte une seule fois
     * @param PageContentType $type type dont le slug nomme l'identifiant dans le contenu d'un bloc de brouillon
     * @param string $id expression DQL de l'identifiant du contenu
     * @param string|null $reference expression DQL du motif LIKE de sa référence dans un texte, null s'il n'est jamais
     *   cité
     * @return string
     */
    private function getPageCountDql(PageContentType $type, string $id, ?string $reference = null): string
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

        $textCondition = '';
        if ($reference !== null) {
            $draftConditions[] = 'JSON_TEXT(usage_draft.data) LIKE ' . $reference;
            $textCondition = sprintf(
                ' OR EXISTS (SELECT usage_text.id FROM %s usage_text JOIN usage_text.pageContent usage_text_content' .
                    ' WHERE usage_text_content.page = usage_page AND usage_text.text LIKE %s)',
                PageContentTranslation::class,
                $reference,
            );
        }

        return $this->buildPageCountDql(
            sprintf(
                'EXISTS (SELECT usage_content.id FROM %s usage_content' .
                    ' WHERE usage_content.page = usage_page AND usage_content.type = %d AND usage_content.typeId = %s)%s',
                PageContent::class,
                $type->value,
                $id,
                $textCondition,
            ),
            implode(' OR ', $draftConditions),
        );
    }

    /**
     * Sous-requête DQL du nombre de pages qui remplissent une condition, en ligne ou dans leur brouillon. Une page
     * compte une seule fois
     * @param string $pageCondition condition DQL sur `usage_page`
     * @param string $draftCondition condition DQL sur `usage_draft`
     * @return string
     */
    private function buildPageCountDql(string $pageCondition, string $draftCondition): string
    {
        return sprintf(
            '(SELECT COUNT(usage_page.id) FROM %s usage_page WHERE %s' .
                ' OR EXISTS (SELECT usage_draft.id FROM %s usage_draft' .
                ' WHERE usage_draft.page = usage_page AND (%s)))',
            Page::class,
            $pageCondition,
            PageDraft::class,
            $draftCondition,
        );
    }
}
