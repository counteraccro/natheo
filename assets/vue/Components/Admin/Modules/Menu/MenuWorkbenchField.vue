<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Éléments et aperçu du menu, qui partagent le même arbre : côte à côte sur toute la largeur de l'écran, ou arbre
 * dans le volet de l'élément avec l'aperçu dans un panneau latéral fermable
 */
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { UiButton } from '@ui';
import MenuPreviewField from '@admin/Modules/Menu/MenuPreviewField.vue';
import MenuTreeField from '@admin/Modules/Menu/MenuTreeField.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import { useMenuTree } from '@/vue/Composables/Admin/Menu/useMenuTree';
import type { FormScreenState, FormPlacement } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminMenu } from '@/ts/Admin/Api/AdminMenu.type';

const props = defineProps<{
  data: Partial<AdminMenu>;
  screen: FormScreenState<AdminMenu>;
  placement?: FormPlacement;
}>();

const { t } = useAdminContext();
const tree = useMenuTree(
  Number(props.data.id),
  props.data.elements ?? [],
  props.screen.resource,
  () => props.data.type,
  // Le formulaire ignore les écritures qu'il annonce lui-même : ses informations sont reprises du menu relu
  (menu) =>
    leaveGuard.amend(props.screen.descriptor.leaveKey, (data) => {
      data.elementCount = menu.elementCount;
      data.updatedAt = menu.updatedAt;
    })
);

// Le menu relu par le formulaire apporte l'arbre à jour
watch(
  () => props.data.elements,
  (list) => tree.setElements(list ?? [])
);

const previewOpen = ref(false);
const opener = ref<InstanceType<typeof UiButton> | null>(null);
const closePreview = (): void => {
  previewOpen.value = false;
  (opener.value?.$el as HTMLElement | undefined)?.focus();
};
const onKeydown = (event: KeyboardEvent): void => {
  if (event.key === 'Escape' && previewOpen.value) closePreview();
};
onMounted(() => document.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown));
</script>

<template>
  <div v-if="placement === 'pane'" class="flex flex-col gap-3">
    <div class="flex justify-end">
      <UiButton
        ref="opener"
        size="sm"
        icon="eye"
        :aria-expanded="previewOpen"
        aria-controls="menu-preview-panel"
        @click="previewOpen ? closePreview() : (previewOpen = true)"
      >
        {{ t('menu.preview.open') }}
      </UiButton>
    </div>
    <MenuTreeField :data="data" :screen="screen" :tree="tree" />
    <Teleport to="body">
      <aside
        v-if="previewOpen"
        id="menu-preview-panel"
        class="fixed inset-y-0 right-0 z-40 flex w-[min(520px,100vw)] flex-col overflow-auto border-l border-line bg-canvas shadow-xl"
        :aria-label="t('menu.preview.title')"
      >
        <div class="sticky top-0 z-[1] flex items-center justify-between bg-canvas py-3 pr-3 pl-5">
          <h2 class="m-0 text-[15px] font-[650]">{{ t('menu.preview.title') }}</h2>
          <UiButton
            variant="ghost"
            size="sm"
            icon="close"
            :aria-label="t('menu.preview.close')"
            @click="closePreview"
          />
        </div>
        <div class="px-5 pb-6">
          <MenuPreviewField :data="data" :screen="screen" :tree="tree" />
        </div>
      </aside>
    </Teleport>
  </div>
  <div v-else class="@container">
    <div class="grid items-start gap-6 @min-[900px]:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
      <MenuTreeField :data="data" :screen="screen" :tree="tree" />
      <div
        class="grid gap-2 border-t border-line pt-5 @min-[900px]:sticky @min-[900px]:top-20 @min-[900px]:border-t-0 @min-[900px]:border-l @min-[900px]:pt-0 @min-[900px]:pl-6"
      >
        <h3 class="m-0 text-sm font-[650]">{{ t('menu.preview.title') }}</h3>
        <MenuPreviewField :data="data" :screen="screen" :tree="tree" />
      </div>
    </div>
  </div>
</template>
