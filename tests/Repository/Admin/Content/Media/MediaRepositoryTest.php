<?php

declare(strict_types=1);
/**
 * Test des usages d'un média lus par MediaRepository
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Repository\Admin\Content\Media;

use App\Entity\Admin\Content\Media\Media;
use App\Enum\Admin\Content\Media\MediaUsageType;
use App\Repository\Admin\Content\Media\MediaRepository;
use App\Service\Global\Media\MediaUrlBuilder;
use App\Tests\AppWebTestCase;

class MediaRepositoryTest extends AppWebTestCase
{
    private MediaRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        $this->repository = $this->em->getRepository(Media::class);
    }

    protected function tearDown(): void
    {
        $this->clearMediaStorage();
        parent::tearDown();
    }

    /**
     * En-tête, texte et brouillon d'une page, réponse d'une FAQ, titre de la langue demandée ou de la langue par défaut
     * @return void
     */
    public function testFindUsages(): void
    {
        $media = $this->createMedia();
        $other = $this->createMedia();
        $url = $this->container->get(MediaUrlBuilder::class);

        $header = $this->createPage(customData: ['headerImg' => $url->url($media->getPath())]);
        $this->createPageTranslation($header, ['locale' => 'fr', 'titre' => 'En-tête']);
        $this->createPageTranslation($header, ['locale' => 'en', 'titre' => 'Header']);

        $text = $this->createPage(customData: ['headerImg' => $url->url($other->getPath())]);
        $this->createPageTranslation($text, ['locale' => 'fr', 'titre' => 'Texte']);
        $content = $this->createPageContent($text);
        $this->createPageContentTranslation($content, [
            'locale' => 'fr',
            'text' => 'Avant ![image](' . $url->path($media->getPath()) . ') après',
        ]);
        $this->createPageContentTranslation($content, [
            'locale' => 'en',
            'text' => '![image](' . $url->path($media->getPath()) . ')',
        ]);

        $drafted = $this->createPage(customData: ['headerImg' => null]);
        $this->createPageTranslation($drafted, ['locale' => 'fr', 'titre' => 'Brouillon']);
        $draft = $this->createPageDraft($drafted);
        $data = $draft->getData();
        $data['pageContents'][0]['pageContentTranslations'][0]['text'] = '![](' . $url->path($media->getPath()) . ')';
        $draft->setData($data);
        $this->em->flush();

        $faq = $this->createFaq();
        $this->createFaqTranslation($faq, ['locale' => 'fr', 'title' => 'Questions']);
        $question = $this->createFaqQuestion($this->createFaqCategory($faq));
        $this->createFaqQuestionTranslation($question, [
            'locale' => 'fr',
            'answer' => 'Voir ' . $url->path($media->getPath()),
        ]);

        $unused = $this->createPage();
        $this->createPageTranslation($unused, ['locale' => 'fr']);

        $this->assertSame(
            [
                ['type' => MediaUsageType::PAGE_HEADER, 'id' => $header->getId(), 'title' => 'Header'],
                ['type' => MediaUsageType::PAGE_TEXT, 'id' => $text->getId(), 'title' => 'Texte'],
                ['type' => MediaUsageType::PAGE_DRAFT, 'id' => $drafted->getId(), 'title' => 'Brouillon'],
                ['type' => MediaUsageType::FAQ_TEXT, 'id' => $faq->getId(), 'title' => 'Questions'],
            ],
            $this->repository->findUsages($media, 'en', 'fr'),
        );
        $this->assertSame('En-tête', $this->repository->findUsages($media, 'fr', 'fr')[0]['title']);
        $this->assertSame(4, $this->repository->countUsages($media));

        $this->assertSame(
            [['type' => MediaUsageType::PAGE_HEADER, 'id' => $text->getId(), 'title' => 'Texte']],
            $this->repository->findUsages($other, 'fr', 'fr'),
        );
        $this->assertSame(1, $this->repository->countUsages($other));
    }

    /**
     * Un média sans usage
     * @return void
     */
    public function testWithoutUsage(): void
    {
        $media = $this->createMedia();
        $this->createPage();

        $this->assertSame([], $this->repository->findUsages($media, 'fr', 'fr'));
        $this->assertSame(0, $this->repository->countUsages($media));
    }
}
