<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Recherche globale de l'API d'administration : une requête par type, extraits en texte brut
 */

namespace App\Service\Api\Admin\Global\Search;

use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Global\GlobalSearchEntity;
use App\Repository\Admin\Content\Carousel\CarouselRepository;
use App\Repository\Admin\Content\Comment\CommentRepository;
use App\Repository\Admin\Content\Faq\FaqRepository;
use App\Repository\Admin\Content\Media\MediaRepository;
use App\Repository\Admin\Content\Menu\MenuRepository;
use App\Repository\Admin\Content\Page\PageRepository;
use App\Repository\Admin\Content\Tag\TagRepository;
use App\Repository\Admin\System\UserRepository;
use App\Service\Api\AppApiService;
use App\Service\Global\Markdown\Carousel\CarouselReference;
use App\Service\Global\User\AvatarUrl;
use Doctrine\ORM\Tools\Pagination\Paginator;
use League\CommonMark\Exception\CommonMarkException;
use Psr\Cache\InvalidArgumentException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminSearchService extends AppApiService
{
    /**
     * Nombre maximal d'extraits par résultat
     * @var int
     */
    public const int MAX_EXCERPTS = 3;

    /**
     * Nombre de caractères gardés de chaque côté du terme dans un extrait
     * @var int
     */
    private const int EXCERPT_CONTEXT = 60;

    /**
     * Indique si l'utilisateur voit le module du type
     * @param GlobalSearchEntity $type
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws InvalidArgumentException
     */
    public function isTypeVisible(GlobalSearchEntity $type): bool
    {
        return $this->getAdminMenuBuilder()->isModuleVisible($type->getModule());
    }

    /**
     * Page de résultats d'un type dans la langue de contenu, lignes décrites par la méthode getAdminSearchResults()
     * du dépôt du type
     * @param GlobalSearchEntity $type
     * @param string $term
     * @param int $page
     * @param int $limit
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function search(GlobalSearchEntity $type, string $term, int $page, int $limit): Paginator
    {
        $locale = $this->getContentLocale();
        $default = $this->getDefaultLocale();
        $repository = $this->getSearchRepository($type);
        return match ($type) {
            GlobalSearchEntity::PAGE => $repository->getAdminSearchResults($term, $locale, $default, $page, $limit),
            GlobalSearchEntity::MENU => $repository->getAdminSearchResults($term, $locale, $page, $limit),
            GlobalSearchEntity::FAQ => $repository->getAdminSearchResults($term, $locale, $default, $page, $limit),
            GlobalSearchEntity::CAROUSEL => $repository->getAdminSearchResults($term, $locale, $default, $page, $limit),
            GlobalSearchEntity::TAG => $repository->getAdminSearchResults($term, $locale, $default, $page, $limit),
            GlobalSearchEntity::USER => $repository->getAdminSearchResults($term, $page, $limit),
            GlobalSearchEntity::COMMENT => $repository->getAdminSearchResults($term, $page, $limit),
            GlobalSearchEntity::MEDIA => $repository->getAdminSearchResults($term, $locale, $page, $limit),
        };
    }

    /**
     * Textes où chercher les extraits des éléments d'une page de résultats, lus en une requête pour les types dont
     * les textes sont dans des éléments liés, sinon dans la ligne de chaque élément
     * @param GlobalSearchEntity $type
     * @param list<array<string, mixed>> $rows lignes de la page de résultats
     * @return array<int, list<array{text: string, markdown: bool}>> id de l'élément => textes
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getTexts(GlobalSearchEntity $type, array $rows): array
    {
        $ids = array_map(fn(array $row) => (int) $row['id'], $rows);
        $locale = $this->getContentLocale();
        $repository = $this->getSearchRepository($type);
        $plain = fn(array $texts, bool $markdown) => array_map(
            fn(array $list) => array_map(
                fn(?string $text) => ['text' => (string) $text, 'markdown' => $markdown],
                $list,
            ),
            $texts,
        );

        return match ($type) {
            GlobalSearchEntity::PAGE => $plain($repository->findSearchTexts($ids, $locale), true),
            GlobalSearchEntity::MENU => $plain($repository->findSearchTexts($ids, $locale), false),
            GlobalSearchEntity::FAQ => $repository->findSearchTexts($ids, $locale),
            GlobalSearchEntity::CAROUSEL => $plain($repository->findSearchTexts($ids, $locale), false),
            GlobalSearchEntity::TAG => [],
            GlobalSearchEntity::USER => $plain(
                array_combine(
                    $ids,
                    array_map(
                        fn(array $row) => [trim($row['firstname'] . ' ' . $row['lastname']), $row['email']],
                        $rows,
                    ),
                ),
                false,
            ),
            GlobalSearchEntity::COMMENT => $plain(
                array_combine($ids, array_map(fn(array $row) => [$row['text']], $rows)),
                true,
            ),
            GlobalSearchEntity::MEDIA => $plain(
                array_combine($ids, array_map(fn(array $row) => [$row['mediaTitle'], $row['alt']], $rows)),
                false,
            ),
        };
    }

    /**
     * Passages de $texts qui contiennent $term, un par texte, MAX_EXCERPTS au plus ; le Markdown et les références aux
     * carrousels sont retirés
     * @param list<array{text: string, markdown: bool}> $texts
     * @param string $term
     * @return string[]
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getExcerpts(array $texts, string $term): array
    {
        $excerpts = [];
        foreach ($texts as $text) {
            if (mb_stripos($text['text'], $term) === false) {
                continue;
            }
            $plain = $text['markdown']
                ? $this->getMarkdownService()->convertMarkdownToText(CarouselReference::strip($text['text']))
                : trim((string) preg_replace('/\s+/u', ' ', $text['text']));
            $excerpt = $this->cutAround($plain, $term);
            if ($excerpt !== null) {
                $excerpts[] = $excerpt;
            }
            if (count($excerpts) === self::MAX_EXCERPTS) {
                break;
            }
        }
        return $excerpts;
    }

    /**
     * Image d'un résultat : image d'en-tête d'une page, avatar d'un utilisateur, vignette d'un média
     * @param GlobalSearchEntity $type
     * @param array<string, mixed> $row
     * @return string|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getImage(GlobalSearchEntity $type, array $row): ?string
    {
        return match ($type) {
            GlobalSearchEntity::PAGE => $row['image'] ?? '' ?: null,
            GlobalSearchEntity::USER => AvatarUrl::file(
                $row['avatar'],
                (string) $this->getParameterBag()->get('app.path.avatar'),
            ),
            GlobalSearchEntity::MEDIA => $row['hasThumbnail'] && $row['path'] !== null
                ? $this->getMediaUrlBuilder()->thumbnailUrl((string) $row['path'])
                : null,
            default => null,
        };
    }

    /**
     * Adresse sur le site d'une page publiée et active qui a une traduction dans la langue de contenu
     * @param GlobalSearchEntity $type
     * @param array<string, mixed> $row
     * @return string|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPublicUrl(GlobalSearchEntity $type, array $row): ?string
    {
        if (
            $type !== GlobalSearchEntity::PAGE ||
            (int) $row['status'] !== PageStatus::PUBLISH->value ||
            $row['disabled'] ||
            $row['slug'] === null
        ) {
            return null;
        }
        return $this->getRouter()->generate('front_index_2', [
            'locale' => $this->getContentLocale(),
            'category' => PageCategory::tryFrom((int) $row['category'])?->getSlug() ?? '',
            'slug' => $row['slug'],
        ]);
    }

    /**
     * Passage de $text autour de la première occurrence de $term, coupé sur des espaces, null sans occurrence
     * @param string $text
     * @param string $term
     * @return string|null
     */
    private function cutAround(string $text, string $term): ?string
    {
        $position = mb_stripos($text, $term);
        if ($position === false) {
            return null;
        }
        $length = mb_strlen($text);
        $termEnd = $position + mb_strlen($term);
        $start = max(0, $position - self::EXCERPT_CONTEXT);
        $end = min($length, $termEnd + self::EXCERPT_CONTEXT);

        if ($start > 0) {
            $space = mb_strpos($text, ' ', $start);
            $start = $space !== false && $space < $position ? $space + 1 : $start;
        }
        if ($end < $length) {
            $space = mb_strrpos(mb_substr($text, 0, $end), ' ');
            $end = $space !== false && $space >= $termEnd ? $space : $end;
        }
        return ($start > 0 ? '…' : '') . mb_substr($text, $start, $end - $start) . ($end < $length ? '…' : '');
    }

    /**
     * Dépôt du type, qui déclare getAdminSearchResults()
     * @param GlobalSearchEntity $type
     * @return PageRepository|MenuRepository|FaqRepository|CarouselRepository|TagRepository|UserRepository|CommentRepository|MediaRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getSearchRepository(
        GlobalSearchEntity $type,
    ): PageRepository|MenuRepository|FaqRepository|CarouselRepository|TagRepository|UserRepository|CommentRepository|MediaRepository {
        /** @var PageRepository|MenuRepository|FaqRepository|CarouselRepository|TagRepository|UserRepository|CommentRepository|MediaRepository $repository */
        $repository = $this->getRepository($type->getEntityClass());
        return $repository;
    }
}
