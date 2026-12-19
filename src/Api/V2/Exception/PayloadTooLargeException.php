<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Erreur 413 en problem+json : contenu demandé ou envoyé trop volumineux
 */

namespace App\Api\V2\Exception;

use ApiPlatform\Metadata\Exception\ProblemExceptionInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class PayloadTooLargeException extends HttpException implements ProblemExceptionInterface
{
    use ProblemExceptionTrait;

    /**
     * @param string $message détail traduit
     */
    public function __construct(string $message = '')
    {
        parent::__construct(413, $message);
    }

    /**
     * Titre de la documentation OpenAPI, traduit dans les réponses par TranslatedErrorProvider
     * @return string|null
     */
    public function getTitle(): ?string
    {
        return 'Payload too large';
    }
}
