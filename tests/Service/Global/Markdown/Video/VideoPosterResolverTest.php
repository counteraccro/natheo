<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test de VideoPosterResolver
 */

namespace App\Tests\Service\Global\Markdown\Video;

use App\Dto\Media\MediaStorageConfig;
use App\Service\Global\Markdown\Video\VideoPosterResolver;
use App\Service\Global\Media\MediaImageProcessor;
use App\Service\Global\Media\MediaMetadataStripper;
use App\Service\Global\Media\MediaStorage;
use App\Service\Global\Media\MediaStorageConfigResolver;
use App\Service\Global\Media\MediaUrlBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class VideoPosterResolverTest extends TestCase
{
    private const string KEY = '2026/11/visite-abcd1234.mp4';

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/natheo-poster-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->root);
    }

    /**
     * Couverture présente : son URL, avec l'hôte de l'option ; absente : null
     * @return void
     */
    public function testPosterUrl(): void
    {
        $resolver = $this->resolver('https://cdn.site.fr');
        $video = 'https://cdn.site.fr/assets/natheotheque/' . self::KEY;
        $this->assertNull($resolver->posterUrl($video));

        (new Filesystem())->dumpFile($this->root . '/public/' . MediaStorageConfig::thumbnailKey(self::KEY), 'webp');
        $poster = 'https://cdn.site.fr/assets/natheotheque/thumbnails/2026/11/visite-abcd1234.webp';
        $this->assertSame($poster, $resolver->posterUrl($video));
        $this->assertSame($poster, $resolver->posterUrl('/assets/natheotheque/' . self::KEY . '?v=1'));
    }

    /**
     * Vidéo hors du stockage : aucune couverture cherchée
     * @return void
     */
    public function testPosterUrlOutsideStorage(): void
    {
        $resolver = $this->resolver('');
        $this->assertNull($resolver->posterUrl('https://videos.example.org/' . self::KEY));
        $this->assertNull($resolver->posterUrl('/assets/natheotheque/../' . self::KEY));
    }

    /**
     * Résolveur sur un stockage temporaire
     * @param string $baseUrl option OS_MEDIA_URL
     * @return VideoPosterResolver
     */
    private function resolver(string $baseUrl): VideoPosterResolver
    {
        $configResolver = $this->createStub(MediaStorageConfigResolver::class);
        $configResolver
            ->method('resolve')
            ->willReturn(
                new MediaStorageConfig(
                    $this->root . '/public',
                    $this->root . '/trash',
                    '/assets/natheotheque',
                    $baseUrl,
                ),
            );

        return new VideoPosterResolver(
            new MediaUrlBuilder($configResolver),
            new MediaStorage($configResolver, new MediaImageProcessor(new MediaMetadataStripper())),
        );
    }
}
