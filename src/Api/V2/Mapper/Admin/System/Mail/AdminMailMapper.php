<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'un email en ressource AdminMail
 */

namespace App\Api\V2\Mapper\Admin\System\Mail;

use App\Api\V2\Mapper\Admin\AdminTranslationMapper;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Output\Admin\System\Mail\AdminMailKeyWord;
use App\Api\V2\Output\Admin\System\Mail\AdminMailTranslation;
use App\Api\V2\Resource\Admin\System\Mail\AdminMail;
use App\Entity\Admin\System\Mail;
use App\Entity\Admin\System\MailTranslation;
use App\Enum\Admin\System\Mail\MailKey;

final readonly class AdminMailMapper
{
    /**
     * @param string[] $locales langues du site
     */
    public function __construct(private array $locales) {}

    /**
     * Ressource complète, avec les mots-clés et chaque langue
     * @param Mail $mail
     * @param string $title
     * @param string $description
     * @param array<string, string> $keyWords libellé de chaque mot-clé
     * @param Permissions $permissions
     * @return AdminMail
     */
    public function map(
        Mail $mail,
        string $title,
        string $description,
        array $keyWords,
        Permissions $permissions,
    ): AdminMail {
        $resource = $this->mapSummary($mail, $title, $description, $permissions);
        $resource->keyWords = array_map(
            fn(string $key) => new AdminMailKeyWord($key, $keyWords[$key]),
            array_keys($keyWords),
        );
        $resource->translations = AdminTranslationMapper::inSiteOrder(
            $this->locales,
            $mail->getMailTranslations(),
            fn(MailTranslation $translation, string $locale) => new AdminMailTranslation(
                $locale,
                (string) $translation->getTitle(),
                (string) $translation->getContent(),
            ),
        );
        return $resource;
    }

    /**
     * Ressource d'une collection
     * @param Mail $mail
     * @param string $title
     * @param string $description
     * @param Permissions $permissions
     * @return AdminMail
     */
    public function mapSummary(Mail $mail, string $title, string $description, Permissions $permissions): AdminMail
    {
        $key = MailKey::from((string) $mail->getKey());
        $resource = new AdminMail();
        $resource->id = (int) $mail->getId();
        $resource->key = $key->getSlug();
        $resource->title = $title;
        $resource->description = $description;
        $resource->recipients = $key->recipient()->getSlug();
        $resource->permissions = $permissions;
        $resource->updatedAt = $mail->getUpdateAt()?->format(\DateTimeInterface::ATOM);
        return $resource;
    }
}
