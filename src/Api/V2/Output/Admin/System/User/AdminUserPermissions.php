<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Droits de l'utilisateur de la session sur un compte
 */

namespace App\Api\V2\Output\Admin\System\User;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminUserPermissions
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de la ressource
     * @var string
     */
    public const string GROUP = 'admin_user:permissions';

    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public bool $edit,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public bool $disable,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public bool $delete,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public bool $impersonate,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public bool $resetPassword,
    ) {}
}
