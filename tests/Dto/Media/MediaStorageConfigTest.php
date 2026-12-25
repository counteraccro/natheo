<?php

declare(strict_types=1);
/**
 * Test de MediaStorageConfig
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Dto\Media;

use App\Dto\Media\MediaStorageConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MediaStorageConfigTest extends TestCase
{
    /**
     * L'URL n'a jamais de double slash, avec ou sans slash final dans les options
     * @param string $baseUrl
     * @param string $webPath
     * @param string $expected
     * @return void
     */
    #[DataProvider('urlProvider')]
    public function testUrl(string $baseUrl, string $webPath, string $expected): void
    {
        $config = new MediaStorageConfig('/root', '/trash', $webPath, $baseUrl);
        $this->assertSame($expected, $config->url('2026/11/photo-abcd1234.jpg'));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function urlProvider(): array
    {
        $file = '/assets/natheotheque/2026/11/photo-abcd1234.jpg';
        return [
            'sans hôte' => ['', '/assets/natheotheque', $file],
            'hôte' => ['http://dev.natheo:8888', '/assets/natheotheque', 'http://dev.natheo:8888' . $file],
            'hôte avec slash final' => ['https://site.fr/', '/assets/natheotheque/', 'https://site.fr' . $file],
            'url externe avec chemin' => [
                'https://cdn.site.fr/medias//',
                'assets/natheotheque',
                'https://cdn.site.fr/medias' . $file,
            ],
            'préfixe sans hôte' => ['sous-dossier/', '/assets/natheotheque', '/sous-dossier' . $file],
            'slash seul' => ['/', '/assets/natheotheque', $file],
        ];
    }

    /**
     * La clé est retrouvée depuis l'URL publique, avec ou sans hôte ; une URL hors du stockage donne null
     * @param string $baseUrl
     * @param string $url
     * @param string|null $expected
     * @return void
     */
    #[DataProvider('keyFromUrlProvider')]
    public function testKeyFromUrl(string $baseUrl, string $url, ?string $expected): void
    {
        $config = new MediaStorageConfig('/root', '/trash', '/assets/natheotheque', $baseUrl);
        $this->assertSame($expected, $config->keyFromUrl($url));
    }

    /**
     * @return array<string, array{string, string, string|null}>
     */
    public static function keyFromUrlProvider(): array
    {
        $key = '2026/11/visite-abcd1234.mp4';
        return [
            'sans hôte' => ['', '/assets/natheotheque/' . $key, $key],
            'query et fragment' => ['', '/assets/natheotheque/' . $key . '?v=2#t=3', $key],
            'hôte' => ['https://cdn.site.fr/medias/', 'https://cdn.site.fr/medias/assets/natheotheque/' . $key, $key],
            'chemin sans hôte malgré l\'option' => ['https://cdn.site.fr', '/assets/natheotheque/' . $key, $key],
            'préfixe sans hôte' => ['sous-dossier', '/sous-dossier/assets/natheotheque/' . $key, $key],
            'encodé' => ['', '/assets/natheotheque/2026/11/visite%201.mp4', '2026/11/visite 1.mp4'],
            'autre hôte' => ['https://cdn.site.fr', 'https://autre.fr/assets/natheotheque/' . $key, null],
            'hors du stockage' => ['', '/assets/autre/' . $key, null],
            'dossier seul' => ['', '/assets/natheotheque/', null],
            'remontée' => ['', '/assets/natheotheque/../../.env', null],
            'remontée encodée' => ['', '/assets/natheotheque/%2E%2E/secret.mp4', null],
            'double slash' => ['', '/assets/natheotheque//2026/a.mp4', null],
        ];
    }

    /**
     * La miniature garde la clé du fichier avec l'extension webp
     * @return void
     */
    public function testThumbnailKey(): void
    {
        $this->assertSame(
            'thumbnails/2026/11/photo-abcd1234.webp',
            MediaStorageConfig::thumbnailKey('2026/11/photo-abcd1234.jpg'),
        );
        $this->assertSame(
            'thumbnails/2026/11/notes-abcd1234.webp',
            MediaStorageConfig::thumbnailKey('2026/11/notes-abcd1234'),
        );
        $this->assertSame('thumbnails/2026/v1.0/notes.webp', MediaStorageConfig::thumbnailKey('/2026/v1.0/notes'));
        $this->assertSame('medium/2026/11/photo.webp', MediaStorageConfig::mediumKey('2026/11/photo.jpg'));
    }

    /**
     * Les segments vides, « . » et « .. » sont retirés
     * @return void
     */
    public function testSegments(): void
    {
        $this->assertSame(['natheotheque', 'medias'], MediaStorageConfig::segments('/../natheotheque/./\\medias//'));
        $this->assertSame([], MediaStorageConfig::segments(''));
    }
}
