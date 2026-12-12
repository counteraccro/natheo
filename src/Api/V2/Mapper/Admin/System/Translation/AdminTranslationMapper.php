<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion des données du module Traductions en ressources de l'API v2
 */

namespace App\Api\V2\Mapper\Admin\System\Translation;

use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\System\Translation\AdminTranslationLocaleStatistic;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationDomain;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationMessage;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationOverride;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationSet;

final readonly class AdminTranslationMapper
{
    /**
     * @param string $domain
     * @param array<string, array{total: int, untranslated: int, overridden: int, orphan: int}> $statistics par langue
     * @return AdminTranslationDomain
     */
    public function mapDomain(string $domain, array $statistics): AdminTranslationDomain
    {
        $resource = new AdminTranslationDomain();
        $resource->domain = $domain;
        foreach ($statistics as $locale => $counts) {
            $resource->locales[] = new AdminTranslationLocaleStatistic(
                (string) $locale,
                $counts['total'],
                $counts['untranslated'],
                $counts['overridden'],
                $counts['orphan'],
            );
        }
        return $resource;
    }

    /**
     * @param string $domain
     * @param string $locale
     * @param string $referenceLocale
     * @param array{total: int, untranslated: int, overridden: int, orphan: int, updatedAt: ?\DateTimeImmutable,
     *     version: string} $statistics
     * @return AdminTranslationSet
     */
    public function mapSet(
        string $domain,
        string $locale,
        string $referenceLocale,
        array $statistics,
    ): AdminTranslationSet {
        $resource = new AdminTranslationSet();
        $resource->domain = $domain;
        $resource->locale = $locale;
        $resource->referenceLocale = $referenceLocale;
        $resource->total = $statistics['total'];
        $resource->untranslated = $statistics['untranslated'];
        $resource->overridden = $statistics['overridden'];
        $resource->orphan = $statistics['orphan'];
        $resource->updatedAt = $statistics['updatedAt']?->format(\DateTimeInterface::ATOM);
        $resource->fingerprint = $statistics['version'];
        return $resource;
    }

    /**
     * @param array<string, mixed> $message message de ApiAdminTranslationService::getMessages()
     * @return AdminTranslationMessage
     */
    public function mapMessage(array $message): AdminTranslationMessage
    {
        $resource = new AdminTranslationMessage();
        $resource->domain = $message['domain'];
        $resource->locale = $message['locale'];
        $resource->key = $message['key'];
        $resource->value = $message['value'];
        $resource->sourceValue = $message['sourceValue'];
        $resource->referenceValue = $message['referenceValue'];
        $resource->parameters = $message['parameters'];
        $resource->untranslated = $message['untranslated'];
        $resource->overridden = $message['overridden'];
        $resource->orphan = $message['orphan'];
        $resource->updatedAt = $message['updatedAt']?->format(\DateTimeInterface::ATOM);
        $resource->updatedBy = $this->mapAuthor($message['authorId'], $message['authorLogin']);
        return $resource;
    }

    /**
     * @param array<string, mixed> $message message modifié de ApiAdminTranslationService::findMessage()
     * @return AdminTranslationOverride
     */
    public function mapOverride(array $message): AdminTranslationOverride
    {
        $resource = new AdminTranslationOverride();
        $resource->domain = $message['domain'];
        $resource->locale = $message['locale'];
        $resource->key = $message['key'];
        $resource->value = (string) $message['value'];
        $resource->updatedAt = $message['updatedAt']?->format(\DateTimeInterface::ATOM);
        $resource->updatedBy = $this->mapAuthor($message['authorId'], $message['authorLogin']);
        return $resource;
    }

    /**
     * @param int|null $id
     * @param string|null $login
     * @return AdminAuthor|null
     */
    private function mapAuthor(?int $id, ?string $login): ?AdminAuthor
    {
        return $id === null ? null : new AdminAuthor($id, (string) $login);
    }
}
