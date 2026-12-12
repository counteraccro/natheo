<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Réponse 502 quand un service externe refuse la demande (ex : transport des emails)
 */

namespace App\Api\V2\Exception;

use ApiPlatform\Metadata\Exception\ProblemExceptionInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class BadGatewayException extends HttpException implements ProblemExceptionInterface
{
    use ProblemExceptionTrait;

    /**
     * @param string $message détail traduit
     */
    public function __construct(string $message = '')
    {
        parent::__construct(502, $message);
    }

    /**
     * Titre de la documentation OpenAPI, traduit dans les réponses par TranslatedErrorProvider
     * @return string|null
     */
    public function getTitle(): ?string
    {
        return 'Bad gateway';
    }
}
