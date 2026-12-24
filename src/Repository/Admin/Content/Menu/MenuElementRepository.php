<?php

declare(strict_types=1);

namespace App\Repository\Admin\Content\Menu;

use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Menu\MenuElement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MenuElement>
 */
class MenuElementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MenuElement::class);
    }

    /**
     * Éléments du menu, sous-éléments compris, avec leurs traductions, triés par position
     * @param Menu $menu
     * @return MenuElement[]
     */
    public function findAdminTree(Menu $menu): array
    {
        return $this->createQueryBuilder('element')
            ->addSelect('translation')
            ->leftJoin('element.menuElementTranslations', 'translation')
            ->where('element.menu = :menu')
            ->setParameter('menu', $menu)
            ->orderBy('element.renderOrder')
            ->addOrderBy('element.id')
            ->getQuery()
            ->getResult();
    }

    /**
     * @param MenuElement $entity
     * @param bool $flush
     * @return void
     */
    public function save(MenuElement $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @param MenuElement $entity
     * @param bool $flush
     * @return void
     */
    public function remove(MenuElement $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
