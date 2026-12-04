<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Pages qui affichent le menu : liste avec statut et bouton « Détacher », recherche pour en rattacher une ; les
 * changements partent avec l'enregistrement du menu, qui annonce les pages retirées d'un autre menu
 */
import { computed, watch } from 'vue';
import { UiBadge, UiButton, UiCombobox, UiField, UiIcon } from '@ui';
import { notify } from '@/vue/Composables/Global/toast';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useCan } from '@/vue/Composables/Admin/useCan';
import { PAGE_SEARCH_OPERATION } from '@/vue/Composables/Admin/Menu/menuPageSearch';
import { pageStatusBadge } from '@/vue/Composables/Admin/Menu/menuPageStatus';
import { createMenuPages, lockReason } from '@/vue/Composables/Admin/Menu/useMenuPages';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminMenu, AdminMenuPage } from '@/ts/Admin/Api/AdminMenu.type';
import type { ComboboxOption } from '@/ts/Admin/Ui/Form/UiCombobox.type';

const props = defineProps<{ data: Partial<AdminMenu>; screen: FormScreenState<AdminMenu>; pages?: AdminMenuPage[] }>();
const emit = defineEmits<{ 'update:pages': [AdminMenuPage[]] }>();

const { api, t, bootstrap } = useAdminContext();
const { canEdit } = props.screen;
const canAttach = useCan().canOperation(PAGE_SEARCH_OPERATION);
const list = computed(() => props.pages ?? []);
const state = createMenuPages({
  api,
  t,
  locale: bootstrap.locale,
  pages: () => list.value,
  setPages: (pages) => emit('update:pages', pages),
  menuId: () => props.data.id,
  position: () => props.data.position,
});
const { leaving } = state;

// Chaque enregistrement réussi change la version : la réponse dit quelles pages ont quitté un autre menu
watch(
  () => props.screen.resource.etag.value,
  () => {
    const message = state.saved(props.data.movedPages);
    if (message) notify('info', message.title, message.text);
  }
);

const pick = (option: ComboboxOption<number>): void => state.attach(option.value);
</script>

<template>
  <div class="flex flex-col gap-3.5">
    <p v-if="!list.length" class="m-0 flex gap-2 rounded-md bg-surface px-3 py-2.5 text-sm text-fg-muted">
      <UiIcon :name="data.defaultMenu ? 'star' : 'file'" class="mt-px size-4 shrink-0 text-fg-subtle" />
      <span>{{ data.defaultMenu ? t('menu.pages.empty_default') : t('menu.pages.empty') }}</span>
    </p>
    <ul v-else class="m-0 grid list-none gap-1.5 p-0" :aria-label="t('menu.pages.label')">
      <li
        v-for="page in list"
        :key="page.id"
        class="flex flex-wrap items-center gap-2.5 rounded-[10px] border px-3 py-2"
        :class="leaving.has(page.id) ? 'border-primary bg-primary-soft' : 'border-line'"
      >
        <span class="flex min-w-0 flex-[1_1_220px] items-start gap-2">
          <UiIcon name="file" class="mt-0.5 size-4 shrink-0 text-fg-subtle" />
          <span class="grid min-w-0 gap-0.5">
            <b class="truncate font-[650]">{{ page.title }}</b>
            <small v-if="leaving.has(page.id)" class="flex gap-1 text-xs text-fg-muted">
              <UiIcon name="info" class="size-3.5 shrink-0" />
              {{ t('menu.pages.leaves', { name: leaving.get(page.id) ?? '' }) }}
            </small>
            <small v-if="canEdit && page.menuLock" class="flex gap-1 text-xs text-fg-muted">
              <UiIcon name="lock" class="size-3.5 shrink-0" />{{ lockReason(t, page.menuLock) }}
            </small>
          </span>
        </span>
        <UiBadge :tone="pageStatusBadge(t, page).tone">{{ pageStatusBadge(t, page).label }}</UiBadge>
        <UiButton
          v-if="canEdit && !page.menuLock"
          size="sm"
          icon="unlink"
          :aria-label="t('menu.pages.detach_label', { title: page.title })"
          @click="state.detach(page.id)"
        >
          {{ t('menu.pages.detach') }}
        </UiButton>
      </li>
    </ul>

    <template v-if="canEdit">
      <p v-if="data.disabled" class="m-0 flex gap-1.5 text-sm text-fg-muted">
        <UiIcon name="ban" class="mt-px size-4 shrink-0" />{{ t('menu.pages.disabled_menu') }}
      </p>
      <UiField v-else-if="canAttach" name="pages" :label="t('menu.pages.attach')" :help="t('menu.pages.attach_help')">
        <UiCombobox
          :search="state.search"
          :placeholder="t('menu.pages.attach_placeholder')"
          :empty-text="t('menu.pages.attach_empty')"
          @select="pick"
        />
      </UiField>
    </template>
  </div>
</template>
