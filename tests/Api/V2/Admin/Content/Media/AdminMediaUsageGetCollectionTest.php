<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Tests de GET /admin/media_usages
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Api\V2\Resource\Admin\Content\Media\AdminMediaUsage;
use App\Service\Global\Media\MediaUrlBuilder;

class AdminMediaUsageGetCollectionTest extends AdminMediaTestCase
{
    /**
     * Pages et FAQ qui affichent le média, titre de la langue de contenu ; liste vide pour un média inconnu,
     * 422 sans média
     * @return void
     */
    public function testCollection(): void
    {
        $headers = $this->contributorHeaders($user);
        $media = $this->createTitledMedia(null, $user, 'Plage');
        $path = $this->container->get(MediaUrlBuilder::class)->path($media->getPath());

        $page = $this->createPage(customData: ['headerImg' => $path]);
        $this->createPageTranslation($page, ['locale' => 'fr', 'titre' => 'Accueil']);
        $this->createPageTranslation($page, ['locale' => 'en', 'titre' => 'Home']);
        $faq = $this->createFaq();
        $this->createFaqTranslation($faq, ['locale' => 'fr', 'title' => 'Questions']);
        $this->createFaqQuestionTranslation($this->createFaqQuestion($this->createFaqCategory($faq)), [
            'locale' => 'fr',
            'answer' => '![plage](' . $path . ')',
        ]);

        $response = $this->requestV2(
            'GET',
            '/admin/media_usages?locale=en&media=' . $media->getId(),
            headers: $headers,
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminMediaUsage::class);
        $this->assertSame(
            [['page_header', $page->getId(), 'Home'], ['faq_text', $faq->getId(), 'Questions']],
            array_map(
                fn(array $usage) => [$usage['type'], $usage['id'], $usage['title']],
                $this->decode($response)['member'],
            ),
        );

        $content = $this->decode($this->requestV2('GET', '/admin/media_usages?media=999999', headers: $headers));
        $this->assertSame([], $content['member']);
        $this->assertProblem($this->requestV2('GET', '/admin/media_usages', headers: $headers), 422);
    }

    /**
     * Vidéo citée dans un bloc texte : la page apparaît dans ses usages
     * @return void
     */
    public function testVideoInText(): void
    {
        $headers = $this->contributorHeaders($user);
        $media = $this->createMedia(null, $user, content: 'video', fileName: 'visite.mp4');
        $path = $this->container->get(MediaUrlBuilder::class)->path($media->getPath());

        $page = $this->createPage();
        $this->createPageTranslation($page, ['locale' => 'fr', 'titre' => 'Tutoriel']);
        $this->createPageContentTranslation($this->createPageContent($page), [
            'locale' => 'fr',
            'text' => "Avant\n\n![Visite](" . $path . ')',
        ]);

        $content = $this->decode(
            $this->requestV2('GET', '/admin/media_usages?media=' . $media->getId(), headers: $headers),
        );
        $this->assertSame(
            [['page_text', $page->getId(), 'Tutoriel']],
            array_map(fn(array $usage) => [$usage['type'], $usage['id'], $usage['title']], $content['member']),
        );
    }

    /**
     * Session back-office et rôle contributeur exigés
     * @return void
     */
    public function testAccess(): void
    {
        $this->assertProblem($this->requestV2('GET', '/admin/media_usages?media=1'), 403);
    }
}
