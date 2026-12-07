<?php

declare(strict_types=1);

namespace App\Repository\Admin\Content\Faq;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Faq\Faq;
use App\Entity\Admin\Content\Faq\FaqCategory;
use App\Entity\Admin\Content\Faq\FaqCategoryTranslation;
use App\Entity\Admin\Content\Faq\FaqQuestion;
use App\Entity\Admin\Content\Faq\FaqQuestionTranslation;
use App\Entity\Admin\Content\Faq\FaqTranslation;
use App\Entity\Admin\Content\Page\PageContent;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Repository\Trait\AdminCollectionQueryTrait;
use App\Repository\Trait\LikeQueryTrait;
use App\Repository\Trait\OrderedQueryTrait;
use App\Repository\Trait\TranslatedFieldQueryTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\AST\Join;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use App\Repository\Trait\AdminSearchQueryTrait;

/**
 * @extends ServiceEntityRepository<Faq>
 *
 * @method Faq|null find($id, $lockMode = null, $lockVersion = null)
 * @method Faq|null findOneBy(array $criteria, array $orderBy = null)
 * @method Faq[]    findAll()
 * @method Faq[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class FaqRepository extends ServiceEntityRepository
{
    use AdminCollectionQueryTrait;
    use LikeQueryTrait;
    use OrderedQueryTrait;
    use TranslatedFieldQueryTrait;
    use AdminSearchQueryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Faq::class);
    }

    /**
     * Sauvegarde
     * @param Faq $entity
     * @param bool $flush
     * @return void
     */
    public function save(Faq $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Supprime
     * @param Faq $entity
     * @param bool $flush
     * @return void
     */
    public function remove(Faq $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Page de la collection d'administration. Chaque ligne vaut [0 => Faq, 'title' => titre de $locale, à défaut de
     * $defaultLocale, 'categoryCount', 'questionCount', 'pageCount', 'authorId', 'authorLogin'] ; compteurs lus en
     * sous-requêtes, l'auteur reste un proxy non chargé
     * @param AdminCollectionQuery $query
     * @param string $locale
     * @param string $defaultLocale
     * @return Paginator
     */
    public function getAdminCollection(AdminCollectionQuery $query, string $locale, string $defaultLocale): Paginator
    {
        $qb = $this->createQueryBuilder('faq')
            ->addSelect(
                'author.id AS authorId',
                'author.login AS authorLogin',
                'SIZE(faq.faqCategories) AS categoryCount',
                '(SELECT COUNT(question.id) FROM ' .
                    FaqQuestion::class .
                    ' question JOIN question.faqCategory question_category' .
                    ' WHERE question_category.faq = faq) AS questionCount',
                '(SELECT COUNT(DISTINCT IDENTITY(page_content.page)) FROM ' .
                    PageContent::class .
                    ' page_content WHERE page_content.type = :faq_type AND page_content.typeId = faq.id) AS pageCount',
            )
            ->leftJoin('faq.user', 'author')
            ->setParameter('faq_type', PageContentType::FAQ->value);

        $title = $this->joinTranslatedField($qb, 'faq.faqTranslations', 'title', $locale, $defaultLocale);
        $qb->addSelect($title . ' AS title');

        return $this->paginateAdminCollection(
            $qb,
            $query,
            [
                'id' => 'faq.id',
                'title' => $title,
                'createdAt' => 'faq.createdAt',
                'updatedAt' => 'faq.updateAt',
            ],
            'faq.disabled',
            'faq.id',
            'faq.user',
            orderFields: ['title' => 'title'],
        );
    }

    /**
     * Titre dans $locale, à défaut dans $defaultLocale, et état des FAQ $ids, indexés par id
     * @param int[] $ids
     * @param string $locale
     * @param string $defaultLocale
     * @return array<int, array{id: int, title: ?string, disabled: bool}>
     */
    public function findTitlesByIds(array $ids, string $locale, string $defaultLocale): array
    {
        if ($ids === []) {
            return [];
        }
        $qb = $this->createQueryBuilder('faq')
            ->select('faq.id', 'faq.disabled')
            ->where('faq.id IN (:ids)')
            ->setParameter('ids', $ids);
        $title = $this->joinTranslatedField($qb, 'faq.faqTranslations', 'title', $locale, $defaultLocale);
        $rows = $qb
            ->addSelect($title . ' AS title')
            ->getQuery()
            ->getArrayResult();
        return array_column($rows, null, 'id');
    }

    /**
     * Retourne une liste de user Paginé
     * @param int $page
     * @param int $limit
     * @param array $queryParams
     * @return Paginator
     */
    public function getAllPaginate(int $page, int $limit, array $queryParams): Paginator
    {
        $orderField = $queryParams['orderField'] ?? '';
        $search = (string) ($queryParams['search'] ?? '');

        // Jointure limitée à la locale : une ligne par FAQ, tri et recherche sur le titre affiché
        $query = $this->createQueryBuilder(Faq::DEFAULT_ALIAS)
            ->leftJoin(
                Faq::DEFAULT_ALIAS . '.faqTranslations',
                FaqTranslation::DEFAULT_ALIAS,
                'WITH',
                FaqTranslation::DEFAULT_ALIAS . '.locale = :locale',
            )
            ->setParameter('locale', (string) ($queryParams['locale'] ?? ''));

        if ($orderField === 'title') {
            $this->applyOrdering($query, FaqTranslation::class, $queryParams);
        } else {
            $this->applyOrdering($query, Faq::class, $queryParams);
        }

        if ($search !== '') {
            $query
                ->andWhere(FaqTranslation::DEFAULT_ALIAS . '.title like :search')
                ->setParameter('search', '%' . $this->escapeLike($search) . '%');
        }

        if (isset($queryParams['userId']) && $queryParams['userId'] !== '') {
            $query->andWhere(Faq::DEFAULT_ALIAS . '.user = :userId');
            $query->setParameter('userId', $queryParams['userId']);
        }
        $paginator = new Paginator($query->getQuery(), true);
        $paginator
            ->getQuery()
            ->setFirstResult($limit * ($page - 1))
            ->setMaxResults($limit);
        return $paginator;
    }

    /**
     * Recherche dans les faqs
     * @param string $search
     * @param string $locale
     * @param int $page
     * @param int $limit
     * @return Paginator
     */
    public function search(string $search, string $locale, int $page, int $limit): Paginator
    {
        $query = $this->createQueryBuilder(Faq::DEFAULT_ALIAS);

        $query
            ->join(Faq::DEFAULT_ALIAS . '.faqTranslations', FaqTranslation::DEFAULT_ALIAS)
            ->leftJoin(Faq::DEFAULT_ALIAS . '.faqCategories', FaqCategory::DEFAULT_ALIAS)
            ->leftJoin(FaqCategory::DEFAULT_ALIAS . '.faqCategoryTranslations', FaqCategoryTranslation::DEFAULT_ALIAS)
            ->leftJoin(FaqCategory::DEFAULT_ALIAS . '.faqQuestions', FaqQuestion::DEFAULT_ALIAS)
            ->leftJoin(FaqQuestion::DEFAULT_ALIAS . '.faqQuestionTranslations', FaqQuestionTranslation::DEFAULT_ALIAS)
            ->leftJoin(Faq::DEFAULT_ALIAS . '.user', User::DEFAULT_ALIAS)
            ->orWhere(
                FaqTranslation::DEFAULT_ALIAS .
                    '.title like :search AND ' .
                    FaqTranslation::DEFAULT_ALIAS .
                    '.locale = :locale',
            )
            ->orWhere(
                FaqCategoryTranslation::DEFAULT_ALIAS .
                    '.title like :search AND ' .
                    FaqCategoryTranslation::DEFAULT_ALIAS .
                    '.locale = :locale',
            )
            ->orWhere(
                FaqQuestionTranslation::DEFAULT_ALIAS .
                    '.title like :search AND ' .
                    FaqQuestionTranslation::DEFAULT_ALIAS .
                    '.locale = :locale',
            )
            ->orWhere(
                FaqQuestionTranslation::DEFAULT_ALIAS .
                    '.answer like :search AND ' .
                    FaqQuestionTranslation::DEFAULT_ALIAS .
                    '.locale = :locale',
            )
            ->orWhere(User::DEFAULT_ALIAS . '.login like :search')
            ->setParameter('search', '%' . $search . '%')
            ->setParameter('locale', $locale);

        $paginator = new Paginator($query->getQuery(), true);
        $paginator
            ->getQuery()
            ->setFirstResult($limit * ($page - 1))
            ->setMaxResults($limit);
        return $paginator;
    }

    /**
     * Page de la recherche globale : FAQ dont le titre, une catégorie, une question ou une réponse de $locale, ou le
     * login de l'auteur, contient $term. Chaque ligne vaut ['id', 'title' (titre de $locale, à défaut de
     * $defaultLocale), 'authorId', 'authorLogin', 'createdAt', 'updatedAt']
     * @param string $term
     * @param string $locale
     * @param string $defaultLocale
     * @param int $page
     * @param int $limit
     * @return Paginator
     */
    public function getAdminSearchResults(
        string $term,
        string $locale,
        string $defaultLocale,
        int $page,
        int $limit,
    ): Paginator {
        $qb = $this->createQueryBuilder('faq')
            ->select(
                'faq.id AS id',
                'faq.createdAt AS createdAt',
                'faq.updateAt AS updatedAt',
                'author.id AS authorId',
                'author.login AS authorLogin',
            )
            ->leftJoin('faq.user', 'author');
        $title = $this->joinTranslatedField($qb, 'faq.faqTranslations', 'title', $locale, $defaultLocale);
        $qb->addSelect($title . ' AS title')->andWhere(
            $qb
                ->expr()
                ->orX(
                    'EXISTS (SELECT search_title.id FROM ' .
                        FaqTranslation::class .
                        ' search_title WHERE search_title.faq = faq AND search_title.locale = :locale AND ' .
                        $this->searchCondition('search_title.title') .
                        ')',
                    'EXISTS (SELECT search_category_title.id FROM ' .
                        FaqCategoryTranslation::class .
                        ' search_category_title JOIN search_category_title.faqCategory search_category' .
                        ' WHERE search_category.faq = faq AND search_category_title.locale = :locale AND ' .
                        $this->searchCondition('search_category_title.title') .
                        ')',
                    'EXISTS (SELECT search_question_text.id FROM ' .
                        FaqQuestionTranslation::class .
                        ' search_question_text JOIN search_question_text.faqQuestion search_question' .
                        ' JOIN search_question.faqCategory search_question_category' .
                        ' WHERE search_question_category.faq = faq AND search_question_text.locale = :locale AND (' .
                        $this->searchCondition('search_question_text.title') .
                        ' OR ' .
                        $this->searchCondition('search_question_text.answer') .
                        '))',
                    $this->searchCondition('author.login'),
                ),
        );
        return $this->paginateSearch($qb, $term, 'faq.updateAt', 'faq.id', $page, $limit);
    }

    /**
     * Catégories, questions et réponses de $locale des FAQ $ids, dans l'ordre des catégories et des questions
     * @param int[] $ids
     * @param string $locale
     * @return array<int, list<array{text: string, markdown: bool}>> id de la FAQ => textes, réponses en Markdown
     */
    public function findSearchTexts(array $ids, string $locale): array
    {
        if ($ids === []) {
            return [];
        }
        $categories = $this->getEntityManager()
            ->createQueryBuilder()
            ->select('IDENTITY(category.faq) AS faqId', 'category.id AS categoryId', 'category_title.title AS title')
            ->from(FaqCategoryTranslation::class, 'category_title')
            ->join('category_title.faqCategory', 'category')
            ->where('category.faq IN (:ids)')
            ->andWhere('category_title.locale = :locale')
            ->setParameter('ids', $ids)
            ->setParameter('locale', $locale)
            ->orderBy('category.renderOrder', 'ASC')
            ->addOrderBy('category.id', 'ASC')
            ->getQuery()
            ->getArrayResult();
        $questions = $this->getEntityManager()
            ->createQueryBuilder()
            ->select(
                'IDENTITY(question.faqCategory) AS categoryId',
                'question_text.title AS title',
                'question_text.answer AS answer',
            )
            ->from(FaqQuestionTranslation::class, 'question_text')
            ->join('question_text.faqQuestion', 'question')
            ->join('question.faqCategory', 'category')
            ->where('category.faq IN (:ids)')
            ->andWhere('question_text.locale = :locale')
            ->setParameter('ids', $ids)
            ->setParameter('locale', $locale)
            ->orderBy('question.renderOrder', 'ASC')
            ->addOrderBy('question.id', 'ASC')
            ->getQuery()
            ->getArrayResult();

        $byCategory = [];
        foreach ($questions as $question) {
            $byCategory[(int) $question['categoryId']][] = ['text' => (string) $question['title'], 'markdown' => false];
            $byCategory[(int) $question['categoryId']][] = ['text' => (string) $question['answer'], 'markdown' => true];
        }
        $texts = [];
        foreach ($categories as $category) {
            $faqId = (int) $category['faqId'];
            $texts[$faqId][] = ['text' => (string) $category['title'], 'markdown' => false];
            array_push($texts[$faqId], ...$byCategory[(int) $category['categoryId']] ?? []);
        }
        return $texts;
    }
}
