<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Reconnaissance des adresses vidéo, sur la fixture partagée avec videoSource.spec.ts
 */

namespace App\Tests\Service\Global\Markdown\Video;

use App\Service\Global\Markdown\Video\VideoSourceParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VideoSourceParserTest extends TestCase
{
    /**
     * Adresses et résultat attendu, lues aussi par Vitest
     */
    private const string FIXTURE = __DIR__ . '/../../../../js/fixtures/natheo-editor/videos.json';

    /**
     * Cas de la fixture, indexés par adresse
     * @return array<string, array{string, array{provider: string, id: string|null}|null}>
     */
    public static function videos(): array
    {
        $videos = json_decode((string) file_get_contents(self::FIXTURE), true, flags: JSON_THROW_ON_ERROR);
        $cases = [];
        foreach ($videos as $video) {
            $cases[$video['url'] === '' ? '(vide)' : $video['url']] = [$video['url'], $video['expected']];
        }
        return $cases;
    }

    /**
     * Même résultat que la règle TypeScript
     * @param string $url
     * @param array{provider: string, id: string|null}|null $expected
     * @return void
     */
    #[DataProvider('videos')]
    public function testParse(string $url, ?array $expected): void
    {
        $source = (new VideoSourceParser())->parse($url);

        if ($expected === null) {
            $this->assertNull($source);
            return;
        }
        $this->assertNotNull($source);
        $this->assertSame($expected['provider'], $source->provider->getSlug());
        $this->assertSame($expected['id'], $source->id);
        $this->assertSame($url, $source->url);
    }

    /**
     * Les espaces autour de l'adresse sont ignorés, l'adresse gardée est nettoyée
     * @return void
     */
    public function testParseTrimsUrl(): void
    {
        $source = (new VideoSourceParser())->parse("  https://youtu.be/aqz-KE-bpKQ\n");

        $this->assertSame('aqz-KE-bpKQ', $source?->id);
        $this->assertSame('https://youtu.be/aqz-KE-bpKQ', $source?->url);
    }
}
