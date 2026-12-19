<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Pages d'erreur servies hors mode debug
 */

namespace App\Tests\Controller\Front;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bridge\Twig\ErrorRenderer\TwigErrorRenderer;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ErrorPageTest extends WebTestCase
{
    /**
     * Une adresse inconnue répond 404 dans la langue de l'adresse, avec un lien vers l'accueil
     * @param string $path
     * @param string $locale
     * @param string $title
     * @return void
     */
    #[DataProvider('getUnknownPaths')]
    public function testUnknownPath(string $path, string $locale, string $title): void
    {
        $client = static::createClient(['debug' => false]);
        $crawler = $client->request('GET', $path);

        $this->assertResponseStatusCodeSame(404);
        $this->assertSelectorExists('html[lang="' . $locale . '"]');
        $this->assertSelectorTextSame('h1', $title);
        $this->assertSame($title, $crawler->filter('title')->text());
        $this->assertStringEndsWith('/' . $locale . '/', (string) $crawler->filter('.actions a')->attr('href'));
        $this->assertStringContainsString('404', $crawler->filter('.code')->text());
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function getUnknownPaths(): array
    {
        return [
            'fr' => ['/fr/inconnue/ici/encore', 'fr', "Cette page n'existe pas"],
            'en' => ['/en/inconnue/ici/encore', 'en', 'This page does not exist'],
            'es' => ['/es/inconnue/ici/encore', 'es', 'Esta página no existe'],
            'back-office' => ['/admin/en/inconnue', 'en', 'This page does not exist'],
        ];
    }

    /**
     * Les autres erreurs ont leur page dans chaque langue, sans le message de l'exception
     * @param int $status
     * @param string $locale
     * @param string $title
     * @return void
     */
    #[DataProvider('getErrors')]
    public function testRender(int $status, string $locale, string $title): void
    {
        static::bootKernel(['debug' => false]);
        $container = static::getContainer();
        $container->get('request_stack')->push(Request::create('/' . $locale . '/page'));

        $html = (new TwigErrorRenderer($container->get('twig')))
            ->render(new HttpException($status, 'mot de passe secret'))
            ->getAsString();

        $this->assertStringContainsString('<html lang="' . $locale . '">', $html);
        $this->assertStringContainsString('<h1>' . $title . '</h1>', html_entity_decode($html, ENT_QUOTES));
        $this->assertStringContainsString((string) $status, $html);
        $this->assertStringNotContainsString('secret', $html);
        $this->assertStringNotContainsString('front_error.', $html);
        $this->assertSame($status === 500 ? 2 : 1, substr_count($html, '<a '));
    }

    /**
     * @return iterable<string, array{int, string, string}>
     */
    public static function getErrors(): iterable
    {
        $titles = [
            500 => [
                'fr' => 'Le site rencontre un problème',
                'en' => 'The site has a problem',
                'es' => 'El sitio tiene un problema',
            ],
            403 => [
                'fr' => 'Cette page ne peut pas s\'afficher',
                'en' => 'This page cannot be displayed',
                'es' => 'Esta página no se puede mostrar',
            ],
        ];
        foreach ($titles as $status => $locales) {
            foreach ($locales as $locale => $title) {
                yield $status . ' ' . $locale => [$status, $locale, $title];
            }
        }
    }
}
