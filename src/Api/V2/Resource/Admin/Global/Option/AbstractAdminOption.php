<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Champs communs des options système et utilisateur de l'API d'administration
 */

namespace App\Api\V2\Resource\Admin\Global\Option;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Concurrency\VersionedResourceInterface;
use App\Api\V2\Output\Admin\Global\Option\AdminOptionCategory;
use App\Api\V2\Output\Admin\Global\Option\AdminOptionChoice;
use App\Api\V2\Output\Admin\Global\Option\AdminOptionTranslation;
use App\Api\V2\Output\Admin\Global\Permissions;
use Symfony\Component\Serializer\Attribute\Groups;

abstract class AbstractAdminOption implements VersionedResourceInterface
{
    /**
     * Groupe de sérialisation des champs communs
     * @var string
     */
    public const string GROUP = 'admin_option:read';

    /**
     * Groupes de sérialisation d'une ressource d'option
     * @var string[]
     */
    public const array GROUPS = [
        self::GROUP,
        Permissions::GROUP,
        AdminOptionChoice::GROUP,
        AdminOptionCategory::GROUP,
        AdminOptionTranslation::GROUP,
    ];

    /**
     * Clé de l'option (site_name)
     */
    #[ApiProperty(required: true, identifier: true)]
    #[Groups([self::GROUP])]
    public string $id = '';

    /**
     * Type de valeur : text, textarea, code, url, email, boolean, choice ou datetime
     */
    #[ApiProperty(required: true)]
    #[Groups([self::GROUP])]
    public string $type = '';

    #[ApiProperty(required: true)]
    #[Groups([self::GROUP])]
    public string $label = '';

    #[ApiProperty(required: true)]
    #[Groups([self::GROUP])]
    public ?string $help = null;

    #[ApiProperty(required: true)]
    #[Groups([self::GROUP])]
    public ?string $placeholder = null;

    #[ApiProperty(required: true)]
    #[Groups([self::GROUP])]
    public bool $required = false;

    /**
     * Booléen pour une option oui / non, chaîne sinon ; null pour une option traduisible
     */
    #[ApiProperty(required: true)]
    #[Groups([self::GROUP])]
    public bool|string|null $value = null;

    /**
     * Textes par langue d'une option traduisible, vide pour les autres
     * @var AdminOptionTranslation[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups([self::GROUP])]
    public array $translations = [];

    /**
     * Texte traduisible vide remplacé par le libellé du thème plutôt que par le texte de la langue par défaut
     */
    #[ApiProperty(required: true)]
    #[Groups([self::GROUP])]
    public bool $emptyFallback = false;

    /**
     * Valeurs proposées d'une option à liste, vide pour les autres
     * @var AdminOptionChoice[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups([self::GROUP])]
    public array $choices = [];

    #[ApiProperty(required: true, genId: false)]
    #[Groups([self::GROUP])]
    public ?AdminOptionCategory $category = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups([self::GROUP])]
    public ?Permissions $permissions = null;

    /**
     * La valeur suffit : la clé est dans l'adresse et la définition dans le code
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return json_encode(
            [
                $this->value,
                array_map(fn(AdminOptionTranslation $text) => [$text->locale, $text->value], $this->translations),
            ],
            JSON_THROW_ON_ERROR,
        );
    }
}
