<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Jeton signé qui ouvre GET /installation/worker pendant une heure après l'installation
 */

namespace App\Service\Api\Installation;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

readonly class InstallationWorkerToken
{
    private const int LIFETIME = 3600;

    public function __construct(
        #[Autowire('%kernel.secret%')] #[\SensitiveParameter] private string $secret,
        private ClockInterface $clock,
    ) {}

    /**
     * @return string expiration et signature séparées par un point
     */
    public function create(): string
    {
        $expiresAt = (string) ($this->clock->now()->getTimestamp() + self::LIFETIME);
        return $expiresAt . '.' . $this->sign($expiresAt);
    }

    /**
     * @param string|null $token
     * @return bool
     */
    public function accepts(?string $token): bool
    {
        [$expiresAt, $signature] = [...explode('.', (string) $token, 2), ''];
        return hash_equals($this->sign($expiresAt), $signature) &&
            (int) $expiresAt >= $this->clock->now()->getTimestamp();
    }

    /**
     * @param string $expiresAt
     * @return string
     */
    private function sign(string $expiresAt): string
    {
        return hash_hmac('sha256', 'installation_worker|' . $expiresAt, $this->secret);
    }
}
