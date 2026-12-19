<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Réponse 409 quand l'état de la ressource empêche une requête valide (ex : suppression d'un élément utilisé)
 */

namespace App\Api\V2\Exception;

use ApiPlatform\Metadata\Exception\ProblemExceptionInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class ConflictException extends ConflictHttpException implements ProblemExceptionInterface
{
    use ProblemExceptionTrait {
        getInstance as private getDefaultInstance;
    }

    /**
     * @param string $message détail traduit
     * @param string|null $instance IRI de l'élément en conflit, comme le média identique d'un envoi
     */
    public function __construct(string $message = '', private readonly ?string $instance = null)
    {
        parent::__construct($message);
    }

    /**
     * @return string|null
     */
    public function getInstance(): ?string
    {
        return $this->instance ?? $this->getDefaultInstance();
    }

    /**
     * Titre de la documentation OpenAPI, traduit dans les réponses par TranslatedErrorProvider
     * @return string|null
     */
    public function getTitle(): ?string
    {
        return 'Conflict';
    }
}
