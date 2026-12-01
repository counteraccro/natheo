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

    /**
     * Retourne une liste de menuElements d'un menu et de son parent.
     * Si parent = null, retourne la liste de premier niveau de menuElement
     * Si showDisabled est à true, affiche aussi les elements masqués
     * @param int $idMenu
     * @param int|null $parent
     * @param bool $showDisabled
     * @return mixed
     */
    public function getMenuElementByMenuAndParent(int $idMenu, ?int $parent = null, bool $showDisabled = true): mixed
    {
        $queryB = $this->createQueryBuilder('me')->where('me.menu =  :idMenu')->setParameter('idMenu', $idMenu);
        if ($parent === null) {
            $queryB->andWhere('me.parent IS NULL');
        } else {
            $queryB->andWhere('me.parent =  :parent')->setParameter('parent', $parent);
        }

        if (!$showDisabled) {
            $queryB->andWhere('me.disabled = :disabled')->setParameter('disabled', false);
        }

        $queryB->addOrderBy('me.renderOrder', \SortDirection::Ascending);

        return $queryB->getQuery()->getResult();
    }
}
