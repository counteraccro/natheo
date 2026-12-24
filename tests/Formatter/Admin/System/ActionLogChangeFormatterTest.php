<?php

declare(strict_types=1);
/**
 * Test des champs modifiés tracés dans le journal des actions
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Formatter\Admin\System;

use App\Enum\Admin\System\Log\LogChannel;
use App\Formatter\Admin\System\ActionLogChangeFormatter;
use PHPUnit\Framework\TestCase;

class ActionLogChangeFormatterTest extends TestCase
{
    /**
     * Champs simples, dates et enums ; identifiants, dates de mise à jour et compteurs écartés
     * @return void
     */
    public function testDiff(): void
    {
        $before = (object) [
            'id' => 1,
            'color' => '#000000',
            'disabled' => false,
            'channel' => LogChannel::APP,
            'publishedAt' => new \DateTimeImmutable('2026-01-01T10:00:00+00:00'),
            'updatedAt' => new \DateTimeImmutable('2026-01-01'),
            'pageCount' => 2,
            'author' => ['id' => 1],
        ];
        $after = clone $before;
        $after->updatedAt = new \DateTimeImmutable('2026-01-02');
        $after->pageCount = 3;
        $this->assertSame([], ActionLogChangeFormatter::diff($before, $after));

        $after->color = '#ffffff';
        $after->channel = LogChannel::AUTH;
        $after->publishedAt = new \DateTimeImmutable('2026-01-01T11:00:00+00:00');
        $this->assertSame(['color', 'channel', 'publishedAt'], ActionLogChangeFormatter::diff($before, $after));
    }

    /**
     * Traductions comparées langue par langue, langue ajoutée comprise ; champ recopié de la langue courante écarté
     * @return void
     */
    public function testDiffTranslations(): void
    {
        $before = [
            'label' => 'Bonjour',
            'translations' => [
                ['locale' => 'fr', 'label' => 'Bonjour', 'slug' => 'bonjour'],
                ['locale' => 'en', 'label' => 'Hello', 'slug' => 'hello'],
            ],
        ];
        $after = [
            'label' => 'Salut',
            'translations' => [
                ['locale' => 'en', 'label' => 'Hello', 'slug' => 'hello-world'],
                ['locale' => 'fr', 'label' => 'Salut', 'slug' => 'bonjour'],
                ['locale' => 'es', 'label' => 'Hola'],
            ],
        ];
        $this->assertSame(
            ['translations.en.slug', 'translations.fr.label', 'translations.es.label'],
            ActionLogChangeFormatter::diff($before, $after),
        );
    }

    /**
     * Liste sans langue et objets imbriqués : le champ entier
     * @return void
     */
    public function testDiffNested(): void
    {
        $before = ['tags' => [1, 2], 'metas' => ['title' => 'A'], 'translations' => 'texte'];
        $after = ['tags' => [2, 1], 'metas' => ['title' => 'B'], 'translations' => 'autre'];
        $this->assertSame(['tags', 'metas', 'translations'], ActionLogChangeFormatter::diff($before, $after));
        $this->assertSame(['metas'], ActionLogChangeFormatter::diff($before, $after, ['tags', 'translations']));
        $this->assertSame(
            [],
            ActionLogChangeFormatter::diff(['metas' => ['a' => 1, 'b' => 2]], ['metas' => ['b' => 2, 'a' => 1]]),
        );
    }
}
