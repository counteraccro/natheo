<?php

declare(strict_types=1);

namespace App\Repository\Admin\Content\Media;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Faq\Faq;
use App\Entity\Admin\Content\Faq\FaqQuestionTranslation;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageContentTranslation;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Entity\Admin\Content\Media\MediaTranslation;
use App\Enum\Admin\Content\Media\MediaType;
use App\Enum\Admin\Content\Media\MediaUsageType;
use App\Repository\Trait\AdminCollectionQueryTrait;
use App\Repository\Trait\TranslatedFieldQueryTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use App\Repository\Trait\AdminSearchQueryTrait;

/**
 * @extends ServiceEntityRepository<Media>
 *
 * @method Media|null find($id, $lockMode = null, $lockVersion = null)
 * @method Media|null findOneBy(array $criteria, array $orderBy = null)
 * @method Media[]    findAll()
 * @method Media[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class MediaRepository extends ServiceEntityRepository
{
    use AdminCollectionQueryTrait;
    use TranslatedFieldQueryTrait;
    use AdminSearchQueryTrait;

    /**
     * Préfixe des colonnes de résultat qui comptent les usages, suivi de la valeur de MediaUsageType
     * @var string
     */
    public const string USAGE_COUNT_PREFIX = 'usage_';

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Media::class);
    }

    public function save(Media $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Media $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Médias hors corbeille d'un dossier (racine si null), avec leurs traductions
     * @param MediaFolder|null $mediaFolder
     * @param string $orderField name ou createdAt
     * @param string $direction ASC ou DESC
     * @return Media[]
     */
    public function findInFolder(
        ?MediaFolder $mediaFolder,
        string $orderField = 'createdAt',
        string $direction = 'ASC',
    ): array {
        $qb = $this->createQueryBuilder('media')
            ->addSelect('mediaTranslation')
            ->leftJoin('media.mediaTranslations', 'mediaTranslation')
            ->where('media.trashedAt IS NULL')
            ->orderBy(
                'media.' . ($orderField === 'name' ? 'name' : 'createdAt'),
                $direction === 'DESC' ? 'DESC' : 'ASC',
            );
        $mediaFolder === null
            ? $qb->andWhere('media.mediaFolder IS NULL')
            : $qb->andWhere('media.mediaFolder = :folder')->setParameter('folder', $mediaFolder);
        return $qb->getQuery()->getResult();
    }

    /**
     * Nombre et poids des médias hors corbeille
     * @return array{count: int, size: int}
     */
    public function getLibraryTotals(): array
    {
        $row = $this->createQueryBuilder('media')
            ->select('COUNT(media.id) AS count', 'COALESCE(SUM(media.size), 0) AS size')
            ->where('media.trashedAt IS NULL')
            ->getQuery()
            ->getSingleResult();
        return ['count' => (int) $row['count'], 'size' => (int) $row['size']];
    }

    /**
     * Nombre de médias jetés eux-mêmes, ceux jetés avec leur dossier exclus
     * @return int
     */
    public function countTrashRoots(): int
    {
        return (int) $this->createQueryBuilder('media')
            ->select('COUNT(media.id)')
            ->where('media.trashedAt IS NOT NULL')
            ->andWhere('media.trashRoot = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Médias hors corbeille des dossiers donnés : nom, clé, poids et dossier
     * @param int[] $folderIds
     * @return list<array{id: int, name: string, path: string, size: int, folderId: int}>
     */
    public function findFilesInFolders(array $folderIds): array
    {
        if ($folderIds === []) {
            return [];
        }
        return $this->createQueryBuilder('media')
            ->select('media.id', 'media.name', 'media.path', 'media.size', 'IDENTITY(media.mediaFolder) AS folderId')
            ->where('IDENTITY(media.mediaFolder) IN (:folders)')
            ->andWhere('media.trashedAt IS NULL')
            ->orderBy('media.id', 'ASC')
            ->setParameter('folders', $folderIds)
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Clés des fichiers des médias des dossiers donnés : hors corbeille si $trashedAt est null, jetés à cette date
     * sinon
     * @param int[] $folderIds
     * @param \DateTimeImmutable|null $trashedAt
     * @return string[]
     */
    public function findKeysInFolders(array $folderIds, ?\DateTimeImmutable $trashedAt): array
    {
        if ($folderIds === []) {
            return [];
        }
        return $this->createInFoldersQueryBuilder($folderIds, $trashedAt)
            ->select('media.path')
            ->getQuery()
            ->getSingleColumnResult();
    }

    /**
     * Nombre de médias des dossiers donnés (voir findKeysInFolders()) dont l'utilisateur n'est pas le propriétaire
     * @param int[] $folderIds
     * @param \DateTimeImmutable|null $trashedAt
     * @param int $userId
     * @return int
     */
    public function countNotOwnedInFolders(array $folderIds, ?\DateTimeImmutable $trashedAt, int $userId): int
    {
        if ($folderIds === []) {
            return 0;
        }
        return (int) $this->createInFoldersQueryBuilder($folderIds, $trashedAt)
            ->select('COUNT(media.id)')
            ->andWhere('media.user IS NULL OR IDENTITY(media.user) <> :user')
            ->setParameter('user', $userId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Nombre de médias des dossiers donnés (voir findKeysInFolders()) affichés par une page ou une FAQ
     * @param int[] $folderIds
     * @param \DateTimeImmutable|null $trashedAt
     * @return int
     */
    public function countUsedInFolders(array $folderIds, ?\DateTimeImmutable $trashedAt): int
    {
        if ($folderIds === []) {
            return 0;
        }
        $used = array_map(fn(string $subquery) => '(' . $subquery . ') > 0', $this->usageCountSubqueries('media.path'));
        $qb = $this->createInFoldersQueryBuilder($folderIds, $trashedAt)->select('COUNT(media.id)');
        return (int) $qb
            ->andWhere($qb->expr()->orX(...array_values($used)))
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Pose la date de corbeille des médias des dossiers donnés jetés à $from (hors corbeille si null), sans en faire
     * des éléments jetés eux-mêmes
     * @param int[] $folderIds
     * @param \DateTimeImmutable|null $from
     * @param \DateTimeImmutable|null $to null pour les restaurer
     * @return void
     */
    public function setTrashedAtInFolders(array $folderIds, ?\DateTimeImmutable $from, ?\DateTimeImmutable $to): void
    {
        if ($folderIds === []) {
            return;
        }
        $this->createInFoldersQueryBuilder($folderIds, $from)
            ->update()
            ->set('media.trashedAt', ':to')
            ->set('media.trashRoot', ':trashRoot')
            ->setParameter('to', $to)
            ->setParameter('trashRoot', false)
            ->getQuery()
            ->execute();
    }

    /**
     * Supprime les médias des dossiers donnés jetés à $trashedAt, traductions comprises (cascade de la base)
     * @param int[] $folderIds
     * @param \DateTimeImmutable $trashedAt
     * @return void
     */
    public function deleteInFolders(array $folderIds, \DateTimeImmutable $trashedAt): void
    {
        if ($folderIds === []) {
            return;
        }
        $this->createInFoldersQueryBuilder($folderIds, $trashedAt)->delete()->getQuery()->execute();
    }

    /**
     * Range à la racine tous les médias des dossiers donnés
     * @param int[] $folderIds
     * @return void
     */
    public function moveToRoot(array $folderIds): void
    {
        if ($folderIds === []) {
            return;
        }
        $this->createQueryBuilder('media')
            ->update()
            ->set('media.mediaFolder', ':root')
            ->where('IDENTITY(media.mediaFolder) IN (:folders)')
            ->setParameter('root', null)
            ->setParameter('folders', $folderIds)
            ->getQuery()
            ->execute();
    }

    /**
     * Médias des dossiers donnés, hors corbeille si $trashedAt est null, jetés à cette date avec leur dossier sinon
     * @param int[] $folderIds
     * @param \DateTimeImmutable|null $trashedAt
     * @return QueryBuilder
     */
    private function createInFoldersQueryBuilder(array $folderIds, ?\DateTimeImmutable $trashedAt): QueryBuilder
    {
        $qb = $this->createQueryBuilder('media')
            ->where('IDENTITY(media.mediaFolder) IN (:folders)')
            ->setParameter('folders', $folderIds);
        return $trashedAt === null
            ? $qb->andWhere('media.trashedAt IS NULL')
            : $qb
                ->andWhere('media.trashedAt = :trashedAt')
                ->andWhere('media.trashRoot = false')
                ->setParameter('trashedAt', $trashedAt);
    }

    /**
     * Page de la collection d'administration. Chaque ligne porte le média, son titre et son texte alternatif dans
     * $locale (à défaut $defaultLocale), son auteur, le chemin d'identifiants de son dossier et ses usages par type (USAGE_COUNT_PREFIX).
     * La corbeille liste les éléments jetés eux-mêmes ; une recherche porte sur toute la médiathèque
     * @param AdminCollectionQuery $query
     * @param string $locale
     * @param string $defaultLocale
     * @param int|null $folderId dossier affiché, racine si null
     * @param MediaType|null $type
     * @param bool $trash
     * @param bool $missingAlt images sans texte alternatif dans la langue par défaut
     * @return Paginator
     */
    public function getAdminCollection(
        AdminCollectionQuery $query,
        string $locale,
        string $defaultLocale,
        ?int $folderId = null,
        ?MediaType $type = null,
        bool $trash = false,
        bool $missingAlt = false,
    ): Paginator {
        $qb = $this->createQueryBuilder('media')
            ->addSelect('author.id AS authorId', 'author.login AS authorLogin', 'folder.treePath AS folderTreePath')
            ->leftJoin('media.user', 'author')
            ->leftJoin('media.mediaFolder', 'folder');
        $title = $this->joinTranslatedField($qb, 'media.mediaTranslations', 'title', $locale, $defaultLocale);
        $alt = $locale === $defaultLocale ? 'translation.alt' : 'COALESCE(translation.alt, default_translation.alt)';
        $qb->addSelect($title . ' AS title', $alt . ' AS alt');
        foreach ($this->usageCountSubqueries('media.path') as $usageType => $subquery) {
            $qb->addSelect('(' . $subquery . ') AS ' . self::USAGE_COUNT_PREFIX . $usageType);
        }

        if ($trash) {
            $qb->where('media.trashedAt IS NOT NULL')->andWhere('media.trashRoot = true');
        } else {
            $qb->where('media.trashedAt IS NULL');
            if ($query->search === null) {
                $folderId === null
                    ? $qb->andWhere('media.mediaFolder IS NULL')
                    : $qb->andWhere('IDENTITY(media.mediaFolder) = :folder')->setParameter('folder', $folderId);
            }
        }
        if ($type !== null) {
            $qb->andWhere('media.type = :type')->setParameter('type', $type);
        }
        if ($missingAlt) {
            $qb->andWhere('media.type = :image_type')
                ->andWhere(
                    'NOT EXISTS (SELECT missing_alt.id FROM ' .
                        MediaTranslation::class .
                        ' missing_alt ' .
                        'WHERE missing_alt.media = media AND missing_alt.locale = :missing_alt_locale ' .
                        "AND missing_alt.alt IS NOT NULL AND missing_alt.alt <> '')",
                )
                ->setParameter('image_type', MediaType::IMG)
                ->setParameter('missing_alt_locale', $defaultLocale);
        }

        return $this->paginateAdminCollection(
            $qb,
            $query,
            [
                'name' => 'media.name',
                'title' => $title,
                'createdAt' => 'media.createdAt',
                'size' => 'media.size',
                'type' => 'media.type',
            ],
            null,
            'media.createdAt',
            'media.user',
            orderFields: ['title' => 'title'],
        );
    }

    /**
     * Usages d'un média : en-tête, blocs texte et brouillon des pages, réponses des FAQ, triés par type puis id.
     * Le titre est celui de $locale, à défaut celui de $defaultLocale
     * @param Media $media
     * @param string $locale
     * @param string $defaultLocale
     * @return list<array{type: MediaUsageType, id: int, title: string|null}>
     */
    public function findUsages(Media $media, string $locale, string $defaultLocale): array
    {
        $usages = [];
        foreach ($this->usageConditions(':path', 'usage') as $type => [$class, $translations, $titleField, $where]) {
            $qb = $this->getEntityManager()
                ->createQueryBuilder()
                ->select('usage.id AS id', 'translation.' . $titleField . ' AS title')
                ->from($class, 'usage')
                ->leftJoin('usage.' . $translations, 'translation', 'WITH', 'translation.locale = :locale')
                ->where($where)
                ->orderBy('usage.id', 'ASC')
                ->setParameter('locale', $locale)
                ->setParameter('path', $media->getPath());
            if ($locale !== $defaultLocale) {
                $qb->select(
                    'usage.id AS id',
                    'COALESCE(translation.' . $titleField . ', fallback.' . $titleField . ') AS title',
                )
                    ->leftJoin('usage.' . $translations, 'fallback', 'WITH', 'fallback.locale = :defaultLocale')
                    ->setParameter('defaultLocale', $defaultLocale);
            }

            foreach ($qb->getQuery()->getArrayResult() as $row) {
                $usages[] = ['type' => MediaUsageType::from($type), 'id' => (int) $row['id'], 'title' => $row['title']];
            }
        }
        return $usages;
    }

    /**
     * Nombre d'usages d'un média, compté comme findUsages()
     * @param Media $media
     * @return int
     */
    public function countUsages(Media $media): int
    {
        $select = [];
        foreach ($this->usageCountSubqueries('media.path') as $type => $subquery) {
            $select[] = '(' . $subquery . ') AS ' . $type;
        }
        $row = $this->createQueryBuilder('media')
            ->select($select)
            ->where('media = :media')
            ->setParameter('media', $media)
            ->getQuery()
            ->getSingleResult();
        return array_sum(array_map('intval', $row));
    }

    /**
     * Sous-requêtes DQL comptant les usages du fichier $pathExpression, une par type d'usage
     * @param string $pathExpression expression DQL de la clé du fichier (media.path)
     * @return array<string, string> sous-requête par valeur de MediaUsageType
     */
    public function usageCountSubqueries(string $pathExpression): array
    {
        $subqueries = [];
        foreach (MediaUsageType::cases() as $case) {
            $alias = 'usage_count_' . $case->value;
            [$class, , , $where] = $this->usageConditions($pathExpression, $alias)[$case->value];
            $subqueries[$case->value] =
                'SELECT COUNT(' . $alias . '.id) FROM ' . $class . ' ' . $alias . ' WHERE ' . $where;
        }
        return $subqueries;
    }

    /**
     * Conditions de chaque type d'usage, sur l'entité qui l'affiche (Page, Faq)
     * @param string $pathExpression expression DQL de la clé du fichier
     * @param string $alias alias de l'entité
     * @return array<string, array{class-string, string, string, string}> entité, relation des traductions,
     * champ du titre et condition, par valeur de MediaUsageType
     */
    private function usageConditions(string $pathExpression, string $alias): array
    {
        $like = "LIKE CONCAT('%', " . $pathExpression . ", '%')";
        $sub = $alias . '_';

        return [
            MediaUsageType::PAGE_HEADER->value => [
                Page::class,
                'pageTranslations',
                'titre',
                $alias . '.headerImg ' . $like,
            ],
            MediaUsageType::PAGE_TEXT->value => [
                Page::class,
                'pageTranslations',
                'titre',
                'EXISTS (SELECT ' .
                $sub .
                'pct.id FROM ' .
                PageContentTranslation::class .
                ' ' .
                $sub .
                'pct JOIN ' .
                $sub .
                'pct.pageContent ' .
                $sub .
                'pc WHERE ' .
                $sub .
                'pc.page = ' .
                $alias .
                ' AND ' .
                $sub .
                'pct.text ' .
                $like .
                ')',
            ],
            MediaUsageType::PAGE_DRAFT->value => [
                Page::class,
                'pageTranslations',
                'titre',
                'EXISTS (SELECT ' .
                $sub .
                'draft.id FROM ' .
                PageDraft::class .
                ' ' .
                $sub .
                'draft WHERE ' .
                $sub .
                'draft.page = ' .
                $alias .
                ' AND JSON_TEXT(' .
                $sub .
                'draft.data) ' .
                $like .
                ')',
            ],
            MediaUsageType::FAQ_TEXT->value => [
                Faq::class,
                'faqTranslations',
                'title',
                'EXISTS (SELECT ' .
                $sub .
                'fqt.id FROM ' .
                FaqQuestionTranslation::class .
                ' ' .
                $sub .
                'fqt JOIN ' .
                $sub .
                'fqt.faqQuestion ' .
                $sub .
                'fq JOIN ' .
                $sub .
                'fq.faqCategory ' .
                $sub .
                'fc WHERE ' .
                $sub .
                'fc.faq = ' .
                $alias .
                ' AND ' .
                $sub .
                'fqt.answer ' .
                $like .
                ')',
            ],
        ];
    }

    /**
     * Page de la recherche globale : médias hors corbeille dont le nom de fichier, ou le titre ou le texte
     * alternatif de $locale, contient $term. Chaque ligne vaut ['id', 'title' (nom du fichier), 'mediaTitle', 'alt'
     * (de $locale), 'path', 'hasThumbnail', 'authorId', 'authorLogin', 'createdAt', 'updatedAt']
     * @param string $term
     * @param string $locale
     * @param int $page
     * @param int $limit
     * @return Paginator
     */
    public function getAdminSearchResults(string $term, string $locale, int $page, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('media')
            ->select(
                'media.id AS id',
                'media.name AS title',
                'translation.title AS mediaTitle',
                'translation.alt AS alt',
                'media.path AS path',
                'media.hasThumbnail AS hasThumbnail',
                'media.createdAt AS createdAt',
                'media.updateAt AS updatedAt',
                'author.id AS authorId',
                'author.login AS authorLogin',
            )
            ->leftJoin('media.user', 'author')
            ->leftJoin('media.mediaTranslations', 'translation', 'WITH', 'translation.locale = :locale')
            ->where('media.trashedAt IS NULL')
            ->setParameter('locale', $locale);
        $qb->andWhere(
            $qb
                ->expr()
                ->orX(
                    $this->searchCondition('media.name'),
                    $this->searchCondition('translation.title'),
                    $this->searchCondition('translation.alt'),
                ),
        );
        return $this->paginateSearch($qb, $term, 'media.updateAt', 'media.id', $page, $limit);
    }
}
