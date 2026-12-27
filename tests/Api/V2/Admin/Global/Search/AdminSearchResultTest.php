<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/search_results
 */

namespace App\Tests\Api\V2\Admin\Global\Search;

use App\Api\V2\Resource\Admin\Global\Search\AdminSearchResult;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Module\CoreModuleId;
use App\Service\Admin\Module\ModuleActivationService;
use App\Tests\Api\V2\AppApiV2TestCase;
use Doctrine\DBAL\Connection;

class AdminSearchResultTest extends AppApiV2TestCase
{
    /**
     * Pages trouvées par leur titre, un bloc texte ou le login de l'auteur ; extraits sans Markdown, adresse publique
     * des pages publiées seules, plus récemment modifiée en premier
     * @return void
     */
    public function testPages(): void
    {
        $headers = $this->superAdminHeaders($user);
        $author = $this->createUserContributeur(['login' => 'zorglub-auteur']);
        $byTitle = $this->createSearchPage($user, 'Le zorglub du titre', 'titre-zorglub', PageStatus::PUBLISH);
        $byText = $this->createSearchPage($user, 'Bloc', 'bloc', PageStatus::DRAFT);
        $content = $this->createPageContent($byText);
        $this->createPageContentTranslation($content, [
            'locale' => 'fr',
            'text' => "Début du texte.\n\n[[carousel:3]]\n\nUn **ZORGLUB** en gras au milieu.",
        ]);
        $byAuthor = $this->createSearchPage($author, 'Auteur', 'auteur', PageStatus::PUBLISH);
        $this->createSearchPage($user, 'Rien', 'rien', PageStatus::PUBLISH);
        $this->touch([$byAuthor, $byText, $byTitle]);

        $response = $this->requestV2('GET', '/admin/search_results?type=page&q=zorglub', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminSearchResult::class);
        $members = $this->decode($response)['member'];
        $this->assertSame([$byTitle->getId(), $byText->getId(), $byAuthor->getId()], array_column($members, 'id'));
        [$titleItem, $textItem, $authorItem] = $members;
        $this->assertSame(
            ['page', 'Le zorglub du titre', []],
            [$titleItem['type'], $titleItem['title'], $titleItem['excerpts']],
        );
        $this->assertSame('/fr/' . PageCategory::PAGE->getSlug() . '/titre-zorglub', $titleItem['publicUrl']);
        $this->assertSame(['Début du texte. Un ZORGLUB en gras au milieu.'], $textItem['excerpts']);
        $this->assertNull($textItem['publicUrl']);
        $this->assertSame(
            ['id' => $author->getId(), 'login' => 'zorglub-auteur'],
            array_diff_key($authorItem['author'], ['@type' => 0]),
        );
    }

    /**
     * Menus, FAQ, carrousels, tags, utilisateurs, commentaires et médias, chacun dans son type
     * @return void
     */
    public function testOtherTypes(): void
    {
        $headers = $this->superAdminHeaders($user);
        $menu = $this->createMenu($user, ['name' => 'Menu principal']);
        $element = $this->createMenuElement($menu);
        $this->createMenuElementTranslation($element, ['locale' => 'fr', 'textLink' => 'Lien zorglub']);

        $faq = $this->createFaq($user);
        $this->createFaqTranslation($faq, ['locale' => 'fr', 'title' => 'Questions']);
        $category = $this->createFaqCategory($faq);
        $this->createFaqCategoryTranslation($category, ['locale' => 'fr', 'title' => 'Catégorie']);
        $question = $this->createFaqQuestion($category);
        $this->createFaqQuestionTranslation($question, [
            'locale' => 'fr',
            'title' => 'Une question',
            'answer' => 'La réponse parle de *zorglub*.',
        ]);

        $carousel = $this->createCarousel($user, 'Accueil', [$this->createMedia()]);
        $this->createCarouselCaption($carousel->getCarouselImages()->first(), 'Une légende zorglub');

        $tag = $this->createTag($user);
        $this->createTagTranslation($tag, ['locale' => 'fr', 'label' => 'Zorglub']);

        $member = $this->createUser(['login' => 'membre', 'email' => 'zorglub@example.org']);

        $comment = $this->createComment(customData: ['author' => 'Jean', 'comment' => 'Bravo zorglub !']);

        $media = $this->createMedia(user: $user, customData: ['name' => 'photo.png']);
        $media->getMediaTranslations()->first()->setAlt('Le zorglub en photo');
        $this->createMedia(
            user: $user,
            customData: [
                'name' => 'zorglub.png',
                'trashedAt' => new \DateTimeImmutable(),
                'trashRoot' => true,
            ],
        );
        $this->em->flush();

        $this->assertSame([[$menu->getId(), 'Menu principal', ['Lien zorglub']]], $this->results('menu', $headers));
        $this->assertSame(
            [[$faq->getId(), 'Questions', ['La réponse parle de zorglub.']]],
            $this->results('faq', $headers),
        );
        $this->assertSame(
            [[$carousel->getId(), 'Accueil', ['Une légende zorglub']]],
            $this->results('carousel', $headers),
        );
        $this->assertSame([[$tag->getId(), 'Zorglub', []]], $this->results('tag', $headers));
        $this->assertSame([[$member->getId(), 'membre', ['zorglub@example.org']]], $this->results('user', $headers));
        $this->assertSame([[$comment->getId(), 'Jean', ['Bravo zorglub !']]], $this->results('comment', $headers));
        $this->assertSame([[$media->getId(), 'photo.png', ['Le zorglub en photo']]], $this->results('media', $headers));

        $response = $this->requestV2('GET', '/admin/search_results?type=media&q=zorglub', headers: $headers);
        $this->assertMatchesResourceCollectionJsonSchema(AdminSearchResult::class);
        $this->assertNotNull($this->decode($response)['member'][0]['image']);
    }

    /**
     * Jokers du LIKE pris à la lettre, terme sans tenir compte de la casse
     * @return void
     */
    public function testLikeEscaping(): void
    {
        $headers = $this->superAdminHeaders($user);
        $percent = $this->createTag($user);
        $this->createTagTranslation($percent, ['locale' => 'fr', 'label' => 'Remise 100% zorglub']);
        $other = $this->createTag($user);
        $this->createTagTranslation($other, ['locale' => 'fr', 'label' => 'Remise 1000 zorglub']);

        $this->assertSame([$percent->getId()], array_column($this->results('tag', $headers, '0%'), 0));
        $this->assertSame([], $this->results('tag', $headers, 'e_1'));
        $this->assertCount(2, $this->results('tag', $headers, 'REMISE'));
    }

    /**
     * Terme de 2 à 100 caractères et type connu exigés
     * @return void
     */
    public function testValidation(): void
    {
        $headers = $this->superAdminHeaders();
        foreach (
            [
                '/admin/search_results?type=page',
                '/admin/search_results?type=page&q=a',
                '/admin/search_results?type=page&q=' . str_repeat('a', 101),
                '/admin/search_results?q=zorglub',
                '/admin/search_results?type=dossier&q=zorglub',
            ]
            as $path
        ) {
            $this->assertProblem($this->requestV2('GET', $path, headers: $headers), 422);
        }
    }

    /**
     * Liste vide pour un type dont le module est masqué à l'utilisateur ou désactivé
     * @return void
     */
    public function testHiddenModule(): void
    {
        $this->createUser(['login' => 'zorglub-membre']);
        $tag = $this->createTag();
        $this->createTagTranslation($tag, ['locale' => 'fr', 'label' => 'zorglub']);
        $contributor = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($contributor);

        $this->assertSame([], $this->results('user', $headers));
        $this->assertCount(1, $this->results('tag', $headers));
        $this->container->get(ModuleActivationService::class)->setModuleDisabled(CoreModuleId::TAG->value, true);
        $this->assertSame([], $this->results('tag', $headers));
    }

    /**
     * La requête SQL renvoyée au super administrateur s'exécute et rend les mêmes éléments, pour chaque type
     * @return void
     */
    public function testSqlQuery(): void
    {
        $headers = $this->superAdminHeaders($user);
        $page = $this->createSearchPage($user, "L'été zorglub 100%", 'ete', PageStatus::PUBLISH);
        $this->createPageContentTranslation($this->createPageContent($page), ['locale' => 'fr', 'text' => 'zorglub']);
        $connection = $this->container->get(Connection::class);

        foreach (['page', 'menu', 'faq', 'carousel', 'tag', 'user', 'comment', 'media'] as $type) {
            $path = '/admin/search_results?sql=true&q=' . 'zorglub' . '&type=' . $type;
            $content = $this->decode($this->requestV2('GET', $path, headers: $headers));
            $rows = $connection->executeQuery($content['sql'])->fetchAllAssociative();
            $this->assertSame(count($content['member']), count($rows), $path . "\n" . $content['sql']);
            $this->assertStringNotContainsString('password', $content['sql'], $path);
        }
    }

    /**
     * Session back-office exigée
     * @return void
     */
    public function testAccess(): void
    {
        $path = '/admin/search_results?type=page&q=zorglub';
        $this->assertProblem($this->requestV2('GET', $path, self::HEADER_NONE), 401);
        $this->assertProblem($this->requestV2('GET', $path, headers: $this->backOfficeTokenHeaders()), 403);
    }

    /**
     * En-têtes d'une session back-office d'un nouveau super administrateur
     * @param User|null $user rempli avec le super administrateur créé
     * @return array<string, string>
     */
    private function superAdminHeaders(?User &$user = null): array
    {
        $user = $this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]);
        return $this->adminSessionHeaders($user);
    }

    /**
     * Page de la catégorie Page avec sa traduction française
     * @param User $user
     * @param string $title
     * @param string $slug
     * @param PageStatus $status
     * @return Page
     */
    private function createSearchPage(User $user, string $title, string $slug, PageStatus $status): Page
    {
        $page = $this->createPage($user, [
            'status' => $status->value,
            'disabled' => false,
            'category' => PageCategory::PAGE->value,
        ]);
        $this->createPageTranslation($page, ['locale' => 'fr', 'titre' => $title, 'url' => $slug]);
        return $page;
    }

    /**
     * Date de modification croissante dans l'ordre des pages, la dernière étant la plus récente
     * @param Page[] $pages
     * @return void
     */
    private function touch(array $pages): void
    {
        foreach ($pages as $index => $page) {
            $this->em
                ->createQuery('UPDATE ' . $page::class . ' p SET p.updateAt = :date WHERE p.id = :id')
                ->setParameter('date', new \DateTimeImmutable('2026-01-01 10:00:00 +' . $index . ' hours'))
                ->setParameter('id', $page->getId())
                ->execute();
        }
    }

    /**
     * Identifiant, titre et extraits des résultats d'un type
     * @param string $type
     * @param array<string, string> $headers
     * @param string $term
     * @return list<array{0: int, 1: string, 2: string[]}>
     */
    private function results(string $type, array $headers, string $term = 'zorglub'): array
    {
        $path = '/admin/search_results?type=' . $type . '&q=' . rawurlencode($term);
        $response = $this->requestV2('GET', $path, headers: $headers);
        $this->assertEquals(200, $response->getStatusCode(), $path);
        return array_map(
            fn(array $item) => [$item['id'], $item['title'], $item['excerpts']],
            $this->decode($response)['member'],
        );
    }
}
