<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 : installation du site, ouverte sans token d'API tant qu'il n'est pas installé
 */

namespace App\Api\V2\Resource\Installation;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ConflictException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\InternalServerErrorException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Exception\TooManyRequestsException;
use App\Api\V2\Input\Installation\InstallationAccountInput;
use App\Api\V2\Input\Installation\InstallationDatabaseInput;
use App\Api\V2\Input\Installation\InstallationDataInput;
use App\Api\V2\Input\Installation\InstallationSiteInput;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Global\WorkerInformation;
use App\Api\V2\Output\Installation\InstallationCheck;
use App\Api\V2\Output\Installation\InstallationDatabase;
use App\Api\V2\Output\Installation\InstallationStepResult;
use App\Api\V2\State\Processor\Installation\CheckInstallationDatabaseProcessor;
use App\Api\V2\State\Processor\Installation\CheckInstallationInputProcessor;
use App\Api\V2\State\Processor\Installation\RunInstallationStepProcessor;
use App\Api\V2\State\Provider\Installation\InstallationProvider;
use App\Api\V2\State\Provider\Installation\InstallationWorkerProvider;
use App\Enum\Installation\InstallationState;
use App\Enum\Installation\InstallationStep;

#[
    ApiResource(
        extraProperties: [OperationSecurityMetadataFactory::ANONYMOUS => true],
        operations: [
            new Get(
                name: 'installation_get',
                uriTemplate: '/installation',
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Vérifie le serveur et donne l\'avancement de l\'installation',
                    description: 'Sans token d\'API. state vaut resumable avec le jeton de l\'installation en cours ' .
                        'dans X-Installation-Token. Toutes les opérations de l\'installation renvoient 404 une fois ' .
                        'le site installé, sauf GET /installation/worker.',
                ),
                provider: InstallationProvider::class,
            ),
            new Post(
                name: 'installation_database_check_post',
                uriTemplate: '/installation/database_check',
                status: 200,
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    TooManyRequestsException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Teste les accès à la base de données, sans rien écrire',
                    description: 'Une connexion refusée renvoie 200 avec sa cause dans status. Une base qui contient ' .
                        'déjà des tables est refusée, sauf celle de l\'installation en cours. Les essais sont ' .
                        'limités par IP.',
                ),
                input: InstallationDatabaseInput::class,
                output: InstallationDatabase::class,
                processor: CheckInstallationDatabaseProcessor::class,
            ),
            new Post(
                name: 'installation_site_check_post',
                uriTemplate: '/installation/site_check',
                status: 204,
                errors: [NotFoundException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Valide les réglages du site, sans rien écrire',
                    description: 'Mêmes règles que l\'étape data.',
                ),
                input: InstallationSiteInput::class,
                output: false,
                processor: CheckInstallationInputProcessor::class,
            ),
            new Post(
                name: 'installation_account_check_post',
                uriTemplate: '/installation/account_check',
                status: 204,
                errors: [NotFoundException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Valide le compte fondateur, sans rien écrire',
                    description: 'Mêmes règles que l\'étape data, une violation par règle de mot de passe manquante.',
                ),
                input: InstallationAccountInput::class,
                output: false,
                processor: CheckInstallationInputProcessor::class,
            ),
            new Post(
                name: 'installation_configuration_post',
                uriTemplate: '/installation/steps/configuration',
                status: 200,
                extraProperties: [self::STEP => InstallationStep::CONFIGURATION],
                errors: [
                    ForbiddenException::class,
                    ConflictException::class,
                    InternalServerErrorException::class,
                    NotFoundException::class,
                    TooManyRequestsException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Écrit .env.local et crée la base de données',
                    description: 'Teste à nouveau les accès, puis renvoie le jeton que les étapes suivantes demandent. Rejouée ' .
                        'avec ce jeton, elle change la base de l\'installation en cours.',
                ),
                input: InstallationDatabaseInput::class,
                output: InstallationStepResult::class,
                processor: RunInstallationStepProcessor::class,
            ),
            new Post(
                name: 'installation_schema_post',
                uriTemplate: '/installation/steps/schema',
                status: 200,
                extraProperties: [self::STEP => InstallationStep::SCHEMA],
                errors: [
                    ForbiddenException::class,
                    ConflictException::class,
                    InternalServerErrorException::class,
                    NotFoundException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Crée les tables',
                    description: 'Joue les migrations absentes de la base. ' .
                        'Demande le jeton dans X-Installation-Token.',
                ),
                input: false,
                output: InstallationStepResult::class,
                processor: RunInstallationStepProcessor::class,
            ),
            new Post(
                name: 'installation_data_post',
                uriTemplate: '/installation/steps/data',
                status: 200,
                extraProperties: [self::STEP => InstallationStep::DATA],
                errors: [
                    ForbiddenException::class,
                    ConflictException::class,
                    InternalServerErrorException::class,
                    NotFoundException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Enregistre les réglages du site et le compte fondateur',
                    description: 'Crée aussi les emails et les tokens d\'API du site. Rejouée, elle remplace les réglages et le ' .
                        'compte. ' .
                        'Demande le jeton dans X-Installation-Token.',
                ),
                input: InstallationDataInput::class,
                output: InstallationStepResult::class,
                processor: RunInstallationStepProcessor::class,
            ),
            new Post(
                name: 'installation_demo_post',
                uriTemplate: '/installation/steps/demo',
                status: 200,
                extraProperties: [self::STEP => InstallationStep::DEMO],
                errors: [
                    ForbiddenException::class,
                    ConflictException::class,
                    InternalServerErrorException::class,
                    NotFoundException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Ajoute le contenu de démonstration',
                    description: 'Étape facultative, sans effet si le contenu a déjà été ajouté. ' .
                        'Demande le jeton dans X-Installation-Token.',
                ),
                input: false,
                output: InstallationStepResult::class,
                processor: RunInstallationStepProcessor::class,
            ),
            new Post(
                name: 'installation_finish_post',
                uriTemplate: '/installation/steps/finish',
                status: 200,
                extraProperties: [self::STEP => InstallationStep::FINISH],
                errors: [
                    ForbiddenException::class,
                    ConflictException::class,
                    InternalServerErrorException::class,
                    NotFoundException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Déclare le site installé',
                    description: 'Renvoie le jeton de GET /installation/worker, valable une heure. ' .
                        'Demande le jeton dans X-Installation-Token.',
                ),
                input: false,
                output: InstallationStepResult::class,
                processor: RunInstallationStepProcessor::class,
            ),
            new Get(
                name: 'installation_worker_get',
                uriTemplate: '/installation/worker',
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'État de la commande messenger:consume après l\'installation',
                    description: 'Demande dans X-Installation-Token le jeton renvoyé par l\'étape finish, 404 sinon.',
                ),
                output: WorkerInformation::class,
                provider: InstallationWorkerProvider::class,
            ),
        ],
    ),
]
final class Installation
{
    /**
     * Clé d'extraProperties donnant l'étape exécutée par une opération
     * @var string
     */
    public const string STEP = 'installationStep';

    /**
     * Opération ouverte une fois le site installé
     * @var string
     */
    public const string WORKER_OPERATION = 'installation_worker_get';

    #[
        ApiProperty(
            required: true,
            identifier: false,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => InstallationState::class],
        ),
    ]
    public string $state = '';

    /**
     * Vrai quand toutes les vérifications sont bonnes
     */
    #[ApiProperty(required: true)]
    public bool $ready = false;

    /**
     * @var InstallationCheck[]
     */
    #[ApiProperty(required: true, genId: false)]
    public array $checks = [];

    /**
     * Serveurs de base de données dont l'extension PHP est chargée
     * @var string[]
     */
    #[
        ApiProperty(
            required: true,
            schema: ['type' => 'array', 'items' => ['type' => 'string', 'enum' => ['mysql', 'postgresql']]],
        ),
    ]
    public array $databaseServers = [];

    /**
     * Adresse du site d'après la requête
     */
    #[ApiProperty(required: true)]
    public string $siteAddress = '';
}
