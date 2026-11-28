<?php

declare(strict_types=1);

namespace App\Repository\Admin\Content\Media;

use App\Entity\Admin\Content\Faq\Faq;
use App\Entity\Admin\Content\Faq\FaqQuestionTranslation;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageContentTranslation;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Enum\Admin\Content\Media\MediaUsageType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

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
}
