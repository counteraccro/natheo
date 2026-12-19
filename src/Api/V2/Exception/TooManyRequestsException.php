<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Limite de requêtes atteinte (429), avec l'en-tête Retry-After
 */

namespace App\Api\V2\Exception;

use ApiPlatform\Metadata\Exception\ProblemExceptionInterface;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Contracts\Translation\TranslatorInterface;

final class TooManyRequestsException extends TooManyRequestsHttpException implements ProblemExceptionInterface
{
    use ProblemExceptionTrait;

    /**
     * Exception avec le message traduit de l'API
     * @param int $retryAfter secondes avant une nouvelle requête
     * @param TranslatorInterface $translator
     * @return self
     */
    public static function create(int $retryAfter, TranslatorInterface $translator): self
    {
        return new self($retryAfter, $translator->trans('api_errors.too.many.requests', domain: 'api_errors'));
    }

    /**
     * Secondes avant que la limite accepte une nouvelle requête
     * @param RateLimit $limit
     * @return int
     */
    public static function secondsBefore(RateLimit $limit): int
    {
        return max(0, $limit->getRetryAfter()->getTimestamp() - time());
    }

    /**
     * Titre de la documentation OpenAPI, traduit dans les réponses par TranslatedErrorProvider
     * @return string|null
     */
    public function getTitle(): ?string
    {
        return 'Too many requests';
    }
}
