<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider du nombre de menus par défaut actifs par position
 */

namespace App\Api\V2\State\Provider\Admin\Content\Menu;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuDefaultCount;
use App\Service\Api\Admin\Content\Menu\ApiAdminMenuService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminMenuDefaultCount>
 */
final readonly class AdminMenuDefaultCountProvider implements ProviderInterface
{
    public function __construct(private ApiAdminMenuService $menuService, private TranslatorInterface $translator) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMenuDefaultCount[]|AdminMenuDefaultCount
     * @throws NotFoundException position inconnue
     */
    public function provide(
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): array|AdminMenuDefaultCount {
        $counts = $this->menuService->countActiveDefaults();
        if ($operation instanceof CollectionOperationInterface) {
            return array_map(
                fn(string $position) => new AdminMenuDefaultCount($position, $counts[$position]),
                array_keys($counts),
            );
        }

        $position = (string) ($uriVariables['position'] ?? '');
        if (!isset($counts[$position])) {
            throw new NotFoundException($this->translator->trans('menu.error.position_invalid', domain: 'menu'));
        }
        return new AdminMenuDefaultCount($position, $counts[$position]);
    }
}
