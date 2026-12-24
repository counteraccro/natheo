<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Langue d'une requête, avec ou sans route
 */

namespace App\Tests\Service\Global;

use App\Service\Global\RequestLocale;
use App\Service\Global\SupportedLocales;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

class RequestLocaleTest extends TestCase
{
    /**
     * @param string $path
     * @param array<string, string> $attributes
     * @param string $accept
     * @param string $expected
     * @return void
     */
    #[DataProvider('getRequests')]
    public function testGet(string $path, array $attributes, string $accept, string $expected): void
    {
        $request = Request::create($path, server: ['HTTP_ACCEPT_LANGUAGE' => $accept]);
        $request->attributes->add($attributes);

        $this->assertSame($expected, $this->createRequestLocale()->get($request));
    }

    /**
     * @return array<string, array{string, array<string, string>, string, string}>
     */
    public static function getRequests(): array
    {
        return [
            'route' => ['/fr/page', ['locale' => 'es'], 'en', 'es'],
            'adresse du site' => ['/en/inconnue/ici', [], 'es', 'en'],
            'adresse du back-office' => ['/admin/es/inconnue', [], 'en', 'es'],
            'navigateur' => ['/inconnue', [], 'de,en;q=0.8', 'en'],
            'langue absente du site' => ['/de/inconnue', [], 'de', 'fr'],
        ];
    }

    /**
     * Langue par défaut sans requête
     * @return void
     */
    public function testWithoutRequest(): void
    {
        $this->assertSame('fr', $this->createRequestLocale()->get(null));
    }

    /**
     * @return RequestLocale
     */
    private function createRequestLocale(): RequestLocale
    {
        return new RequestLocale(new SupportedLocales('fr|en|es'), 'fr');
    }
}
