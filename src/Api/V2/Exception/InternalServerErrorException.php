<?php

declare(strict_types=1);
/**
 * Erreur 500 au format Problem, détail traduit et générique, cause écrite dans les logs
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Exception;

use ApiPlatform\Metadata\Exception\ProblemExceptionInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class InternalServerErrorException extends HttpException implements ProblemExceptionInterface
{
    use ProblemExceptionTrait;

    /**
     * @param string $message détail traduit
     */
    public function __construct(string $message = '')
    {
        parent::__construct(500, $message);
    }

    /**
     * Titre de la documentation OpenAPI, traduit dans les réponses par TranslatedErrorProvider
     * @return string|null
     */
    public function getTitle(): ?string
    {
        return 'Internal server error';
    }
}
