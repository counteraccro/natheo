/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Registre des blocs du tableau de bord : blocs déclarés par les modules, filtrés par module, opération et règle
 */
import { computed, inject, type Component, type ComputedRef, type InjectionKey } from 'vue';
import { toComponent } from '@/vue/Composables/Admin/Screen/adminTheme';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminModuleDefinition } from '@/vue/Composables/Admin/defineAdminModule';
import type { DashboardBlock, DashboardBlockContext } from '@/ts/Admin/Dashboard/DashboardBlock.type';
import type { AdminMenu } from '@/vue/Composables/Admin/useAdminMenu';

export const DASHBOARD_BLOCKS: InjectionKey<DashboardBlock[]> = Symbol('natheo.admin.dashboard_blocks');

/** Composants des blocs, créés une fois pour ne pas remonter un bloc à chaque rendu */
const components = new WeakMap<object, Component>();

/**
 * Composant affichable d'un bloc
 * @param block
 */
export function blockComponent(block: DashboardBlock): Component {
  const key = block.component as object;
  let component = components.get(key);
  if (component === undefined) {
    component = toComponent(block.component);
    components.set(key, component);
  }
  return component;
}

/**
 * Blocs de tous les modules, outils de dev écartés
 * @param modules
 */
export function dashboardBlocksOf(modules: AdminModuleDefinition[]): DashboardBlock[] {
  return modules
    .filter((module) => !module.debug)
    .flatMap((module) =>
      (module.dashboard ?? []).map((block) => ({ ...block, module: module.id, domains: module.domains ?? [] }))
    );
}

/**
 * Blocs affichés, par position puis identifiant
 * @param blocks
 * @param menu modules et opérations visibles
 * @param context
 */
export function visibleDashboardBlocks(
  blocks: DashboardBlock[],
  menu: Pick<AdminMenu, 'isModuleVisible' | 'hasOperation'>,
  context: DashboardBlockContext
): DashboardBlock[] {
  return blocks
    .filter(
      (block) =>
        menu.isModuleVisible(block.module) &&
        (block.operation === undefined || menu.hasOperation(block.operation)) &&
        (block.visible?.(context) ?? true)
    )
    .sort((a, b) => a.position - b.position || a.id.localeCompare(b.id));
}

/**
 * Blocs du tableau de bord de l'utilisateur
 */
export function useDashboardBlocks(): ComputedRef<DashboardBlock[]> {
  const blocks = inject(DASHBOARD_BLOCKS, []);
  const { menu, bootstrap, can } = useAdminContext();
  return computed(() => visibleDashboardBlocks(blocks, menu, { bootstrap, can, menu }));
}
