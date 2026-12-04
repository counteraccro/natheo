<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Position du menu sur la page et mise en page, choisies sur des vignettes ; changer de position garde le type quand
 * il existe à la nouvelle position
 */
import { computed, ref, watch } from 'vue';
import { UiField } from '@ui';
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
const types = computed(() => menuPosition(props.position ?? 'header').types);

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
      <template #default="{ id, describedBy }">
        <div
          :id="id"
          role="radiogroup"
          :aria-labelledby="`${id}-label`"
          :aria-describedby="describedBy"
          class="grid grid-cols-2 gap-2 @xl:grid-cols-4"
        >
          <label
            v-for="choice in MENU_POSITIONS"
            :key="choice.value"
            class="flex items-center gap-2.5 rounded-lg border border-line-strong bg-bg py-2 pr-2.5 pl-2 text-[13px] font-semibold has-checked:border-primary has-checked:bg-primary-soft has-checked:text-on-primary-soft has-checked:shadow-[0_0_0_1px_var(--primary)] has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary has-enabled:cursor-pointer has-enabled:hover:border-field has-disabled:not-has-checked:opacity-55"
          >
            <input
              type="radio"
              class="sr-only"
              :name="`${id}-position`"
              :value="choice.value"
              :checked="position === choice.value"
              :disabled="!canEdit"
              @change="choosePosition(choice.value)"
            />
            <MenuPositionZone :position="choice.value" :muted="position !== choice.value" class="h-[29px] w-10" />
            <span>{{ t(choice.label) }}</span>
          </label>
        </div>
      </template>
    </UiField>

    <UiField
      :label="t('menu.editor.type')"
      name="type"
      :help="leavesPages ? t('menu.editor.position_pages_help') : undefined"
    >
      <template #default="{ id, describedBy }">
        <div
          :id="id"
          role="radiogroup"
          :aria-labelledby="`${id}-label`"
          :aria-describedby="describedBy"
          class="grid grid-cols-2 gap-2.5 @xl:grid-cols-3"
        >
          <label
            v-for="choice in types"
            :key="choice.value"
            class="grid gap-2 rounded-xl border border-line-strong bg-bg px-2 pt-2 pb-2.5 text-[13px] font-semibold has-checked:border-primary has-checked:shadow-[0_0_0_1px_var(--primary)] has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary has-enabled:cursor-pointer has-enabled:hover:border-field has-disabled:not-has-checked:opacity-55"
          >
            <input
              type="radio"
              class="sr-only"
              :name="`${id}-type`"
              :value="choice.value"
              :checked="type === choice.value"
              :disabled="!canEdit"
              @change="emit('update:type', choice.value)"
            />
            <MenuLayoutThumbnail
              :type="choice.value"
              :position="position ?? 'header'"
              :selected="type === choice.value"
            />
            <span class="flex items-center gap-1.5">
              <span v-if="type === choice.value" class="size-2 shrink-0 rounded-full bg-primary" aria-hidden="true" />
              {{ t(choice.label) }}
            </span>
          </label>
        </div>
      </template>
    </UiField>
  </div>
</template>
