<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/carousels
 */

namespace App\Tests\Api\V2\Admin\Content\Carousel;

use App\Api\V2\Resource\Admin\Content\Carousel\AdminCarousel;
use Doctrine\DBAL\Connection;

class AdminCarouselGetCollectionTest extends AdminCarouselTestCase
{
    /**
     * Compteur, aperçu des trois premières images hors corbeille, auteur et droits, sans les images
     * @return void
     */
    public function testCollection(): void
    {
        $headers = $this->contributorHeaders($user);
        $medias = array_map(fn(int $i) => $this->createMedia(fileName: $i . '.png'), range(1, 4));
        $trashed = $this->createMedia(customData: ['trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true]);
        $mine = $this->createCarousel($user, 'Accueil', $medias);
        $other = $this->createCarousel(null, 'Autre', [$trashed, $medias[0]], ['disabled' => true]);

        $response = $this->requestV2('GET', '/admin/carousels', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminCarousel::class);
        $content = $this->decode($response);
        $this->assertSame([$other->getId(), $mine->getId()], array_column($content['member'], 'id'));

        [$otherItem, $mineItem] = $content['member'];
        $this->assertSame(
            ['Accueil', 'full_width', 4, $user->getLogin()],
            [$mineItem['title'], $mineItem['format'], $mineItem['imageCount'], $mineItem['author']['login']],
        );
        $this->assertSame([4, 1], [$mineItem['visibleImageCount'], $otherItem['visibleImageCount']]);
        $this->assertCount(3, $mineItem['previewUrls']);
        $this->assertCount(1, $otherItem['previewUrls']);
        $this->assertSame([true, false], [$mineItem['permissions']['edit'], $otherItem['permissions']['edit']]);
        $this->assertArrayNotHasKey('images', $mineItem);
        $this->assertArrayNotHasKey('translations', $mineItem);
    }

    /**
     * Aperçu rempli avec les images suivantes quand les premières sont à la corbeille
     * @return void
     */
    public function testPreviewSkipsTrashedImages(): void
    {
        $headers = $this->contributorHeaders($user);
        $trashed = array_map(
            fn(int $i) => $this->createMedia(
                fileName: 'trashed-' . $i . '.png',
                customData: ['trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true],
            ),
            range(1, 3),
        );
        $visible = array_map(fn(int $i) => $this->createMedia(fileName: 'visible-' . $i . '.png'), range(1, 4));
        $this->createCarousel($user, 'Accueil', [...$trashed, ...$visible]);

        $content = $this->decode($this->requestV2('GET', '/admin/carousels', headers: $headers));
        $this->assertCount(3, $content['member'][0]['previewUrls']);
    }

    /**
     * Recherche, tri par titre, statut, auteur et pagination
     * @return void
     */
    public function testFilters(): void
    {
        $headers = $this->contributorHeaders($user);
        $alpha = $this->createCarousel($user, 'Alpha')->getId();
        $beta = $this->createCarousel(null, 'beta', [], ['disabled' => true])->getId();
        $gamma = $this->createCarousel($user, 'Gamma')->getId();

        $this->assertSame([$beta], $this->ids('/admin/carousels?search=BET', $headers));
        $this->assertSame([$beta], $this->ids('/admin/carousels?search=TA%20ES&locale=es', $headers));
        $this->assertSame([$alpha, $beta, $gamma], $this->ids('/admin/carousels?order[title]=asc', $headers));
        $this->assertSame([$beta], $this->ids('/admin/carousels?status=disabled', $headers));
        $this->assertSame([$gamma, $alpha], $this->ids('/admin/carousels?author=me', $headers));
        $this->assertSame([$beta], $this->ids('/admin/carousels?itemsPerPage=1&page=2', $headers));
        $this->assertProblem($this->requestV2('GET', '/admin/carousels?order[title]=haut', headers: $headers), 422);
    }

    /**
     * La requête SQL renvoyée au super administrateur rend les mêmes carrousels, dans le même ordre
     * @return void
     */
    public function testSqlQuery(): void
    {
        $user = $this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($user);
        $this->createCarousel($user, "L'été ? 100%", [$this->createMedia()]);
        $this->createCarousel($user, "l'été ? 100% bis");
        $this->createCarousel(null, 'Autre');
        $connection = $this->container->get(Connection::class);

        foreach (['', '&search=' . rawurlencode("L'ÉTÉ ? 100%") . '&order[title]=desc', '&author=me'] as $query) {
            $response = $this->requestV2('GET', '/admin/carousels?sql=true' . $query, headers: $headers);
            $content = $this->decode($response);
            $this->assertNotSame([], $content['member'], $query);
            $this->assertStringNotContainsString('password', $content['sql']);
            $rows = $connection->executeQuery($content['sql'])->fetchAllAssociative();
            $ids = array_map(
                fn(array $row) => (int) current(
                    array_filter($row, fn(string $column) => str_starts_with($column, 'id_'), ARRAY_FILTER_USE_KEY),
                ),
                $rows,
            );
            $this->assertSame(array_column($content['member'], 'id'), $ids, $content['sql']);
        }
    }

    /**
     * @param string $path
     * @param array $headers
     * @return int[]
     */
    private function ids(string $path, array $headers): array
    {
        $response = $this->requestV2('GET', $path, headers: $headers);
        $this->assertEquals(200, $response->getStatusCode(), $path);
        return array_column($this->decode($response)['member'], 'id');
    }
}
