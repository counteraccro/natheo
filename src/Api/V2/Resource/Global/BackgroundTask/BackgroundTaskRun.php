<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 : passage sur les tâches en arrière-plan, demandé par le navigateur
 */

namespace App\Api\V2\Resource\Global\BackgroundTask;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Global\BackgroundTask\RunBackgroundTasksProcessor;

#[
    ApiResource(
        shortName: 'BackgroundTaskRun',
        extraProperties: [OperationSecurityMetadataFactory::ANONYMOUS => true],
        operations: [
            new Post(
                name: 'background_task_run_post',
                uriTemplate: '/background_task_runs',
                status: 204,
                errors: [],
                openapi: new OpenApiOperation(
                    summary: 'Traite les tâches en arrière-plan en attente',
                    description: 'Sans token d\'API. À appeler sans attendre la réponse quand une réponse de l\'API ' .
                        'porte l\'en-tête X-Background-Tasks. Répond toujours 204, sans rien faire si la commande ' .
                        'messenger:consume tourne, si un passage est en cours ou si le dernier est trop récent.',
                ),
                input: false,
                output: false,
                processor: RunBackgroundTasksProcessor::class,
            ),
        ],
    ),
]
final class BackgroundTaskRun {}
