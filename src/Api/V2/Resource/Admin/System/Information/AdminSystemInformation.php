<?php

declare(strict_types=1);
/**
 * Ressource API v2 d'administration : versions et réglages du serveur qui fait tourner le site
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Resource\Admin\System\Information;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\System\Information\AdminInformationCommand;
use App\Api\V2\Output\Admin\System\Information\AdminInformationDatabase;
use App\Api\V2\Output\Admin\System\Information\AdminInformationNatheo;
use App\Api\V2\Output\Admin\System\Information\AdminInformationPhp;
use App\Api\V2\Output\Global\WorkerInformation;
use App\Api\V2\State\Provider\Admin\System\Information\AdminSystemInformationProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminSystemInformation',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::INFO->value],
        operations: [
            new Get(
                name: 'admin_system_information_get',
                uriTemplate: '/admin/system_information',
                errors: [],
                openapi: new OpenApiOperation(
                    summary: 'Versions et réglages du serveur qui fait tourner le site',
                    description: 'Nathéo, PHP, serveur web et base de données. La base est lue sur la connexion ' .
                        'Doctrine, sans l\'utilisateur ni le mot de passe, avec ses totaux comptés comme dans GET ' .
                        '/admin/database_tables. Une limite vaut null quand elle est ' .
                        'retirée, les tailles sont en octets. commands liste les commandes à lancer sur le ' .
                        'serveur, avec leur rôle dans la langue de l\'interface, et worker dit si messenger:consume ' .
                        'tourne.',
                ),
                normalizationContext: ['groups' => ['admin_system_information:read']],
                provider: AdminSystemInformationProvider::class,
            ),
        ],
    ),
]
final class AdminSystemInformation
{
    #[ApiProperty(required: true, identifier: false, genId: false)]
    #[Groups(['admin_system_information:read'])]
    public AdminInformationNatheo $natheo;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_system_information:read'])]
    public AdminInformationPhp $php;

    /**
     * Logiciel du serveur web, null quand le serveur ne le donne pas
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_system_information:read'])]
    public ?string $webServer = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_system_information:read'])]
    public AdminInformationDatabase $database;

    /**
     * @var AdminInformationCommand[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_system_information:read'])]
    public array $commands = [];

    /**
     * État de la commande messenger:consume
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_system_information:read'])]
    public WorkerInformation $worker;
}
