<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Position du menu sur la page et mise en page, choisies sur des vignettes ; changer de position garde le type quand
 * il existe à la nouvelle position
 */
import { computed, ref, watch } from 'vue';
import { UiChoiceCards, UiField } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { MENU_POSITIONS, menuPosition, menuTypeFor } from '@/vue/Composables/Admin/Menu/menuLayouts';
import MenuLayoutThumbnail from '@admin/Modules/Menu/MenuLayoutThumbnail.vue';
import MenuPositionZone from '@admin/Modules/Menu/MenuPositionZone.vue';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminMenu } from '@/ts/Admin/Api/AdminMenu.type';
import type { MenuPosition, MenuType } from '@/ts/Front/Api/Menu.type';

const props = defineProps<{
  data: Partial<AdminMenu>;
  screen: FormScreenState<AdminMenu>;
  position?: MenuPosition;
  type?: MenuType;
}>();
const emit = defineEmits<{ 'update:position': [MenuPosition]; 'update:type': [MenuType] }>();

const { t } = useAdminContext();
const { canEdit, isNew } = props.screen;
const positions = computed(() => MENU_POSITIONS.map((choice) => ({ value: choice.value, label: t(choice.label) })));
const types = computed(() =>
  menuPosition(props.position ?? 'header').types.map((choice) => ({ value: choice.value, label: t(choice.label) }))
);

// Position enregistrée, relue à chaque lecture ou enregistrement de l'élément
const savedPosition = ref<MenuPosition | undefined>(props.position);
watch(
  () => props.screen.resource.etag.value,
  () => (savedPosition.value = props.data.position)
);
const leavesPages = computed(
  () => !isNew.value && (props.data.pageCount ?? 0) > 0 && props.position !== savedPosition.value
);

const choosePosition = (position: MenuPosition): void => {
  emit('update:position', position);
  emit('update:type', menuTypeFor(position, props.type ?? ''));
};
</script>

<template>
  <div class="@container flex flex-col gap-[18px]">
    <UiField :label="t('menu.editor.position')" name="position">
      <UiChoiceCards
        :model-value="position"
        :options="positions"
        layout="inline"
        :disabled="!canEdit"
        class="grid grid-cols-2 gap-2 @xl:grid-cols-4"
        @update:model-value="choosePosition"
      >
        <template #thumbnail="{ option, selected }">
          <MenuPositionZone :position="option.value" :muted="!selected" class="h-[29px] w-10" />
        </template>
      </UiChoiceCards>
    </UiField>

    <UiField
      :label="t('menu.editor.type')"
      name="type"
      :help="leavesPages ? t('menu.editor.position_pages_help') : undefined"
    >
      <UiChoiceCards
        :model-value="type"
        :options="types"
        :disabled="!canEdit"
        class="grid grid-cols-2 gap-2.5 @xl:grid-cols-3"
        @update:model-value="emit('update:type', $event)"
      >
        <template #thumbnail="{ option, selected }">
          <MenuLayoutThumbnail :type="option.value" :position="position ?? 'header'" :selected="selected" />
        </template>
      </UiChoiceCards>
    </UiField>
  </div>
</template>
