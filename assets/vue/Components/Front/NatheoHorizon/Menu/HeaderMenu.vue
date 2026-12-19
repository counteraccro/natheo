<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.2
 * Menu de l'en-tête sur grand écran : sous-menus déroulants en cascade ou méga menu en colonnes selon la disposition de
 * chaque élément, ouverts au survol ou au clic
 */
import { useFrontContext } from '@/vue/Composables/Front/useFrontContext';
import { useMenus } from '@/vue/Composables/Front/useMenus';
import NavPanel from '@/vue/Components/Front/NatheoHorizon/Layout/NavPanel.vue';
import CascadeMenuList from '@/vue/Components/Front/NatheoHorizon/Menu/CascadeMenuList.vue';
import MenuLink from '@/vue/Components/Front/NatheoHorizon/Menu/MenuLink.vue';
import NestedMenuList from '@/vue/Components/Front/NatheoHorizon/Menu/NestedMenuList.vue';
import type { Menu, MenuElement } from '@/ts/Front/Api/Menu.type';

const props = defineProps<{ menu: Menu }>();
const { translate } = useFrontContext();
const { layoutOfElement, isActive } = useMenus();

function megaColumns(element: MenuElement): string {
  const columns = layoutOfElement(props.menu, element).columns;
  return `repeat(${Math.min(columns, element.children.length)}, minmax(190px, 1fr))`;
}
</script>

<template>
  <nav :aria-label="translate.menu.headerLabel" class="ml-2 hidden lg:block">
    <ul class="flex gap-1">
      <li v-for="element in menu.elements" :key="element.id">
        <MenuLink
          v-if="!element.children.length"
          :element="element"
          dot="bg-mod-third"
          class="inline-flex min-h-11 items-center gap-1.5 rounded-nh px-3 font-medium text-on-night-muted no-underline hover:bg-white/10 aria-[current=page]:text-on-night"
        />
        <NavPanel v-else :label="element.label" :current="isActive(element)" hover>
          <div
            v-if="layoutOfElement(menu, element).kind === 'mega'"
            class="grid gap-6 p-5"
            :style="{ gridTemplateColumns: megaColumns(element) }"
          >
            <div v-for="child in element.children" :key="child.id">
              <MenuLink
                :element="child"
                class="mb-1 flex items-center gap-2 text-[0.95rem] font-bold text-fg no-underline"
              />
              <NestedMenuList
                v-if="child.children.length"
                :elements="child.children"
                link-class="flex min-h-10 items-center gap-2 font-medium text-fg-muted no-underline hover:text-primary"
                nested-class="ml-1 border-l border-line pl-3"
              />
            </div>
          </div>
          <CascadeMenuList v-else :elements="element.children" class="min-w-57 p-1.5" />
        </NavPanel>
      </li>
    </ul>
  </nav>
</template>
