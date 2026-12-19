<?php

declare(strict_types=1);

namespace App\Repository\Admin\Content\Media;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Repository\Trait\AdminCollectionQueryTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MediaFolder>
 *
 * @method MediaFolder|null find($id, $lockMode = null, $lockVersion = null)
 * @method MediaFolder|null findOneBy(array $criteria, array $orderBy = null)
 * @method MediaFolder[]    findAll()
 * @method MediaFolder[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class MediaFolderRepository extends ServiceEntityRepository
{
    use AdminCollectionQueryTrait;

    /**
     * Préfixe des colonnes de résultat qui portent les statistiques d'un dossier, suivi du nom de la statistique
     * @var string
     */
    public const string STAT_PREFIX = 'stat_';

    /**
     * Nombre d'aperçus d'un dossier
     * @var int
     */
    public const int PREVIEW_COUNT = 3;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MediaFolder::class);
    }

    public function save(MediaFolder $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(MediaFolder $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Sous-dossiers hors corbeille d'un dossier (racine si null), triés par nom
     * @param MediaFolder|null $parent
     * @return MediaFolder[]
     */
    public function findChildren(?MediaFolder $parent): array
    {
        $qb = $this->createQueryBuilder('mediaFolder')
            ->where('mediaFolder.trashedAt IS NULL')
            ->orderBy('mediaFolder.name', 'ASC');
        $parent === null
            ? $qb->andWhere('mediaFolder.parent IS NULL')
            : $qb->andWhere('mediaFolder.parent = :parent')->setParameter('parent', $parent);
        return $qb->getQuery()->getResult();
    }

    /**
     * Nom de chaque dossier demandé, indexé par identifiant
     * @param int[] $ids
     * @return array<int, string>
     */
    public function findNamesByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $rows = $this->createQueryBuilder('folder')
            ->select('folder.id', 'folder.name')
            ->where('folder.id IN (:ids)')
            ->setParameter('ids', array_values(array_unique($ids)))
            ->getQuery()
            ->getArrayResult();
        return array_column($rows, 'name', 'id');
    }

    /**
     * Dossiers hors corbeille du sous-arbre de $folder, lui compris, du plus haut au plus profond
     * @param MediaFolder $folder
     * @return list<array{id: int, name: string, treePath: string}>
     */
    public function findSubtree(MediaFolder $folder): array
    {
        return $this->createQueryBuilder('folder')
            ->select('folder.id', 'folder.name', 'folder.treePath')
            ->where('folder.treePath LIKE :prefix')
            ->andWhere('folder.trashedAt IS NULL')
            ->orderBy('folder.treePath', 'ASC')
            ->setParameter('prefix', $folder->getTreePath() . '%')
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Page de la collection d'administration. Chaque ligne porte le dossier, son auteur et ses statistiques
     * (STAT_PREFIX, voir statSelects()). La corbeille liste les dossiers jetés eux-mêmes ; une recherche porte sur
     * toute la médiathèque
     * @param AdminCollectionQuery $query
     * @param int|null $parentId dossier parent, racine si null
     * @param bool $trash
     * @return Paginator
     */
    public function getAdminCollection(AdminCollectionQuery $query, ?int $parentId, bool $trash): Paginator
    {
        $qb = $this->createSummaryQueryBuilder();
        if ($trash) {
            $qb->where('folder.trashedAt IS NOT NULL')->andWhere('folder.trashRoot = true');
        } else {
            $qb->where('folder.trashedAt IS NULL');
            if ($query->search === null) {
                $parentId === null
                    ? $qb->andWhere('folder.parent IS NULL')
                    : $qb->andWhere('IDENTITY(folder.parent) = :parent')->setParameter('parent', $parentId);
            }
        }

        return $this->paginateAdminCollection(
            $qb,
            $query,
            ['name' => 'folder.name', 'createdAt' => 'folder.createdAt'],
            null,
            'folder.name',
            'folder.user',
        );
    }

    /**
     * Tous les dossiers hors corbeille, triés par nom, lignes de même forme que getAdminCollection()
     * @return list<array<string|int, mixed>>
     */
    public function getAdminTree(): array
    {
        return $this->createSummaryQueryBuilder()
            ->where('folder.trashedAt IS NULL')
            ->orderBy('folder.name', 'ASC')
            ->addOrderBy('folder.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Statistiques d'un dossier (voir statSelects())
     * @param MediaFolder $folder
     * @return array{mediaCount: int, size: int, folderCount: int}
     */
    public function findStats(MediaFolder $folder): array
    {
        $select = [];
        foreach ($this->statSelects('folder') as $name => $subquery) {
            $select[] = '(' . $subquery . ') AS ' . $name;
        }
        $row = $this->createQueryBuilder('folder')
            ->select($select)
            ->where('folder = :folder')
            ->setParameter('folder', $folder)
            ->getQuery()
            ->getSingleResult();
        return [
            'mediaCount' => (int) $row['mediaCount'],
            'size' => (int) $row['size'],
            'folderCount' => (int) $row['folderCount'],
        ];
    }

    /**
     * Sous-requêtes DQL des statistiques du dossier $alias : médias et poids de son sous-arbre, sous-dossiers
     * directs. Un dossier hors corbeille compte les éléments hors corbeille, un dossier jeté ceux jetés avec lui
     * @param string $alias
     * @return array{mediaCount: string, size: string, folderCount: string}
     */
    public function statSelects(string $alias): array
    {
        $scope = fn(string $element) => '((' .
            $alias .
            '.trashedAt IS NULL AND ' .
            $element .
            '.trashedAt IS NULL) OR (' .
            $element .
            '.trashedAt = ' .
            $alias .
            '.trashedAt AND ' .
            $element .
            '.trashRoot = false))';
        $inSubtree = fn(string $element) => 'SELECT %s FROM ' .
            Media::class .
            ' ' .
            $element .
            ' JOIN ' .
            $element .
            '.mediaFolder ' .
            $element .
            '_folder WHERE ' .
            $element .
            "_folder.treePath LIKE CONCAT($alias.treePath, '%%') AND " .
            $scope($element);

        return [
            'mediaCount' => sprintf($inSubtree('subtree_media'), 'COUNT(subtree_media.id)'),
            'size' => sprintf($inSubtree('subtree_size'), 'SUM(subtree_size.size)'),
            'folderCount' =>
                'SELECT COUNT(child_folder.id) FROM ' .
                MediaFolder::class .
                ' child_folder WHERE child_folder.parent = ' .
                $alias .
                ' AND ' .
                $scope('child_folder'),
        ];
    }

    /**
     * Clés des fichiers des derniers médias à miniature du sous-arbre de chaque dossier hors corbeille demandé, du
     * plus récent au plus ancien, PREVIEW_COUNT au plus par dossier
     * @param int[] $folderIds
     * @return array<int, string[]> clés indexées par identifiant de dossier
     */
    public function findPreviewKeys(array $folderIds): array
    {
        if ($folderIds === []) {
            return [];
        }
        $em = $this->getEntityManager();
        $connection = $em->getConnection();
        $quote = $connection->getDatabasePlatform()->quoteSingleIdentifier(...);
        $mediaMeta = $em->getClassMetadata(Media::class);
        $folderMeta = $this->getClassMetadata();
        $media = fn(string $field) => 'media.' . $quote($mediaMeta->getColumnName($field));
        $folder = fn(string $alias, string $field) => $alias . '.' . $quote($folderMeta->getColumnName($field));

        // Rang de chaque média dans le sous-arbre de chaque dossier, calculé en un seul passage
        $sql =
            'SELECT folder_id, path FROM (SELECT ' .
            $folder('folder', 'id') .
            ' AS folder_id, ' .
            $media('path') .
            ' AS path, ROW_NUMBER() OVER (PARTITION BY ' .
            $folder('folder', 'id') .
            ' ORDER BY ' .
            $media('id') .
            ' DESC) AS position FROM ' .
            $quote($folderMeta->getTableName()) .
            ' folder JOIN ' .
            $quote($folderMeta->getTableName()) .
            ' media_folder ON ' .
            $folder('media_folder', 'treePath') .
            ' LIKE CONCAT(' .
            $folder('folder', 'treePath') .
            ", '%') JOIN " .
            $quote($mediaMeta->getTableName()) .
            ' media ON media.' .
            $quote($mediaMeta->getSingleAssociationJoinColumnName('mediaFolder')) .
            ' = ' .
            $folder('media_folder', 'id') .
            ' WHERE ' .
            $folder('folder', 'id') .
            ' IN (:folders) AND ' .
            $folder('folder', 'trashedAt') .
            ' IS NULL AND ' .
            $media('trashedAt') .
            ' IS NULL AND ' .
            $media('hasThumbnail') .
            ' = :thumbnail) ranked WHERE position <= :count ORDER BY folder_id ASC, position ASC';
        $rows = $connection
            ->executeQuery(
                $sql,
                [
                    'folders' => array_values(array_unique($folderIds)),
                    'thumbnail' => true,
                    'count' => self::PREVIEW_COUNT,
                ],
                ['folders' => ArrayParameterType::INTEGER, 'thumbnail' => ParameterType::BOOLEAN],
            )
            ->fetchAllAssociative();

        $keys = [];
        foreach ($rows as $row) {
            $keys[(int) $row['folder_id']][] = (string) $row['path'];
        }
        return $keys;
    }

    /**
     * Identifiants des dossiers du sous-arbre de $folder, lui compris : hors corbeille si $trashedAt est null,
     * jetés avec lui sinon. Un dossier jeté lui-même dans ce sous-arbre en est exclu avec son contenu, même jeté à la
     * même seconde
     * @param MediaFolder $folder
     * @param \DateTimeImmutable|null $trashedAt
     * @return int[]
     */
    public function findSubtreeIds(MediaFolder $folder, ?\DateTimeImmutable $trashedAt): array
    {
        $qb = $this->createQueryBuilder('folder')
            ->select('folder.id', 'folder.treePath', 'folder.trashRoot')
            ->where('folder.treePath LIKE :prefix')
            ->setParameter('prefix', $folder->getTreePath() . '%');
        $trashedAt === null
            ? $qb->andWhere('folder.trashedAt IS NULL')
            : $qb->andWhere('folder.trashedAt = :trashedAt')->setParameter('trashedAt', $trashedAt);
        $rows = $qb->getQuery()->getArrayResult();

        $nestedRoots = [];
        foreach ($rows as $row) {
            if ($row['trashRoot'] && $row['id'] !== $folder->getId()) {
                $nestedRoots[] = $row['treePath'];
            }
        }
        $ids = [];
        foreach ($rows as $row) {
            foreach ($nestedRoots as $nestedRoot) {
                if (str_starts_with($row['treePath'], $nestedRoot)) {
                    continue 2;
                }
            }
            $ids[] = (int) $row['id'];
        }
        return $ids;
    }

    /**
     * Nombre de dossiers jetés eux-mêmes, sous-dossiers jetés avec eux exclus
     * @return int
     */
    public function countTrashRoots(): int
    {
        return (int) $this->createQueryBuilder('folder')
            ->select('COUNT(folder.id)')
            ->where('folder.trashedAt IS NOT NULL')
            ->andWhere('folder.trashRoot = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Dossiers jetés eux-mêmes dont le parent est l'un des dossiers donnés
     * @param int[] $parentIds
     * @return MediaFolder[]
     */
    public function findTrashRootsIn(array $parentIds): array
    {
        if ($parentIds === []) {
            return [];
        }
        return $this->createQueryBuilder('folder')
            ->where('IDENTITY(folder.parent) IN (:parents)')
            ->andWhere('folder.trashRoot = true')
            ->setParameter('parents', $parentIds)
            ->getQuery()
            ->getResult();
    }

    /**
     * Nombre de dossiers donnés dont l'utilisateur n'est pas le propriétaire
     * @param int[] $ids
     * @param int $userId
     * @return int
     */
    public function countNotOwnedBy(array $ids, int $userId): int
    {
        if ($ids === []) {
            return 0;
        }
        return (int) $this->createQueryBuilder('folder')
            ->select('COUNT(folder.id)')
            ->where('folder.id IN (:ids)')
            ->andWhere('folder.user IS NULL OR IDENTITY(folder.user) <> :user')
            ->setParameter('ids', $ids)
            ->setParameter('user', $userId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Vrai quand un dossier hors corbeille de même nom, sans tenir compte de la casse, existe dans le parent
     * @param string $name
     * @param int|null $parentId racine si null
     * @param int|null $excludedId dossier ignoré (celui qui est modifié)
     * @return bool
     */
    public function isNameTaken(string $name, ?int $parentId, ?int $excludedId = null): bool
    {
        $qb = $this->createQueryBuilder('folder')
            ->select('COUNT(folder.id)')
            ->where('LOWER(folder.name) = :name')
            ->andWhere('folder.trashedAt IS NULL')
            ->setParameter('name', mb_strtolower($name));
        $parentId === null
            ? $qb->andWhere('folder.parent IS NULL')
            : $qb->andWhere('IDENTITY(folder.parent) = :parent')->setParameter('parent', $parentId);
        if ($excludedId !== null) {
            $qb->andWhere('folder.id <> :excluded')->setParameter('excluded', $excludedId);
        }
        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * Pose la date de corbeille des dossiers donnés, null pour les restaurer
     * @param int[] $ids
     * @param \DateTimeImmutable|null $trashedAt
     * @return void
     */
    public function setTrashedAt(array $ids, ?\DateTimeImmutable $trashedAt): void
    {
        if ($ids === []) {
            return;
        }
        $this->createQueryBuilder('folder')
            ->update()
            ->set('folder.trashedAt', ':trashedAt')
            ->set('folder.trashRoot', ':trashRoot')
            ->where('folder.id IN (:ids)')
            ->setParameter('trashedAt', $trashedAt)
            ->setParameter('trashRoot', false)
            ->setParameter('ids', $ids)
            ->getQuery()
            ->execute();
    }

    /**
     * Remplace le début du chemin d'identifiants des dossiers d'un sous-arbre. La position est écrite dans la requête :
     * PostgreSQL lit SUBSTRING(x FROM paramètre) comme une expression régulière
     * @param string $oldPrefix
     * @param string $newPrefix
     * @return void
     */
    public function replaceTreePathPrefix(string $oldPrefix, string $newPrefix): void
    {
        $this->createQueryBuilder('folder')
            ->update()
            ->set(
                'folder.treePath',
                'CONCAT(:newPrefix, SUBSTRING(folder.treePath, ' . (mb_strlen($oldPrefix) + 1) . '))',
            )
            ->where('folder.treePath LIKE :oldPrefix')
            ->setParameter('newPrefix', $newPrefix)
            ->setParameter('oldPrefix', $oldPrefix . '%')
            ->getQuery()
            ->execute();
    }

    /**
     * Supprime les dossiers donnés, liens entre eux retirés avant pour ne pas dépendre de l'ordre de suppression
     * @param int[] $ids
     * @return void
     */
    public function deleteByIds(array $ids): void
    {
        if ($ids === []) {
            return;
        }
        $this->createQueryBuilder('folder')
            ->update()
            ->set('folder.parent', ':parent')
            ->where('folder.id IN (:ids)')
            ->setParameter('parent', null)
            ->setParameter('ids', $ids)
            ->getQuery()
            ->execute();
        $this->createQueryBuilder('folder')
            ->delete()
            ->where('folder.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->execute();
    }

    /**
     * Requête des lignes de collection : dossier, auteur en scalaires et statistiques
     * @return QueryBuilder
     */
    private function createSummaryQueryBuilder(): QueryBuilder
    {
        $qb = $this->createQueryBuilder('folder')
            ->addSelect('author.id AS authorId', 'author.login AS authorLogin')
            ->leftJoin('folder.user', 'author');
        foreach ($this->statSelects('folder') as $name => $subquery) {
            $qb->addSelect('(' . $subquery . ') AS ' . self::STAT_PREFIX . $name);
        }
        return $qb;
    }
}
