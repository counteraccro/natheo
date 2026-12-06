<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Onglet Contenu : mise en page en vignettes, plan de la page (image d'en-tête, titre, emplacements) et éditeur du
 * bloc ouvert ; une mise en page plus petite retire, après confirmation, les blocs des emplacements en trop ; deux
 * blocs s'échangent par glisser-déposer ou par le menu du bloc
 */
import { computed, ref } from 'vue';
import { UiButton, UiChoiceCards, UiDropdown, UiDropdownItem, UiField, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import { useCan } from '@/vue/Composables/Admin/useCan';
import { toComponent } from '@/vue/Composables/Admin/Screen/adminTheme';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { PAGE_RENDERS, pageRender } from '@/vue/Composables/Admin/Page/pageStates';
import { blocksOutside, emptyBlockContent } from '@/vue/Composables/Admin/Page/pageContent';
import { usePageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';
import { PAGE_BLOCK_TYPES, pageBlockType } from '@admin/Modules/Page/pageBlockTypes';
import PageLayoutThumbnail from '@admin/Modules/Page/PageLayoutThumbnail.vue';
import type { AdminPageBlock, AdminPageBlockType } from '@/ts/Admin/Api/AdminPage.type';

const { t, bootstrap } = useAdminContext();
const { confirm } = useConfirm();
const { canOperation } = useCan();
const { editor, locale, localeIndex, slot: current } = usePageEditor();
const form = computed(() => editor.form.value!);
const readonly = computed(() => editor.readOnly.value);

const editors = new Map(PAGE_BLOCK_TYPES.map((type) => [type.type, toComponent(type.editor)]));
const summaries = new Map(PAGE_BLOCK_TYPES.map((type) => [type.type, toComponent(type.summary)]));
const addable = computed(() => PAGE_BLOCK_TYPES.filter((type) => !type.operation || canOperation(type.operation)));

const renders = computed(() => PAGE_RENDERS.map((render) => ({ value: render.value, label: t(render.label) })));
const rows = computed(() => pageRender(form.value.render).rows);
const title = computed(() => form.value.translations[localeIndex.value]?.title || t('page.content.title_placeholder'));
const dragged = ref<number | null>(null);

const blockAt = (slot: number): AdminPageBlock | undefined => form.value.blocks.find((block) => block.slot === slot);
const indexOf = (block: AdminPageBlock): number => form.value.blocks.indexOf(block);
const opened = computed(() => blockAt(current.value));
const slots = computed(() => rows.value.flat());

const sortBlocks = (): void => {
  form.value.blocks.sort((a, b) => a.slot - b.slot);
};

const chooseRender = async (render: string): Promise<void> => {
  const removed = blocksOutside(form.value, render);
  if (removed.length) {
    const labels = removed.map((block) => `${block.slot} (${t(pageBlockType(block.type).label)})`).join(', ');
    const ok = await confirm({
      title: t('page.dialog.layout_title'),
      message: t('page.dialog.layout_text', { count: removed.length, blocks: labels }),
      tone: 'danger',
      confirmLabel: t('page.dialog.layout_confirm'),
      confirmIcon: 'trash',
    });
    if (!ok) return;
    form.value.blocks = form.value.blocks.filter((block) => !removed.includes(block));
  }
  form.value.render = render as typeof form.value.render;
  if (!slots.value.includes(current.value)) current.value = 1;
};

const addBlock = (slot: number, type: AdminPageBlockType): void => {
  form.value.blocks.push({ id: null, slot, type, content: emptyBlockContent(type, bootstrap.locales) });
  sortBlocks();
  current.value = slot;
};

const removeBlock = async (block: AdminPageBlock): Promise<void> => {
  const ok = await confirm({
    title: t('page.dialog.block_delete_title', { slot: block.slot }),
    message: t('page.dialog.block_delete_text'),
    tone: 'danger',
    confirmLabel: t('page.dialog.block_delete_confirm'),
    confirmIcon: 'trash',
  });
  if (ok) form.value.blocks = form.value.blocks.filter((item) => item !== block);
};

const swap = (from: number, to: number): void => {
  if (from === to) return;
  const a = blockAt(from);
  const b = blockAt(to);
  if (a) a.slot = to;
  if (b) b.slot = from;
  sortBlocks();
  current.value = to;
};

const onDrop = (slot: number): void => {
  if (dragged.value !== null) swap(dragged.value, slot);
  dragged.value = null;
};
</script>

<template>
  <div class="flex flex-col gap-5">
    <UiField :label="t('page.content.layout')" name="render">
      <UiChoiceCards
        :model-value="form.render"
        :options="renders"
        layout="icon"
        :disabled="readonly"
        class="flex flex-wrap gap-2"
        @update:model-value="chooseRender"
      >
        <template #thumbnail="{ option, selected }">
          <PageLayoutThumbnail :render="option.value" :selected="selected" />
        </template>
      </UiChoiceCards>
    </UiField>

    <section class="overflow-hidden rounded-lg border border-line" :aria-label="t('page.content.plan')">
      <div class="relative flex min-h-28 flex-col justify-end gap-1 overflow-hidden bg-surface px-5 py-4">
        <template v-if="form.headerImage">
          <img :src="form.headerImage" alt="" class="absolute inset-0 size-full object-cover" />
          <span class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></span>
        </template>
        <span v-else class="flex items-center gap-1.5 text-xs text-fg-subtle">
          <UiIcon name="image" class="size-3.5" />{{ t('page.content.no_header') }}
        </span>
        <h2 class="relative m-0 text-lg font-[650]" :class="form.headerImage ? 'text-white' : 'text-fg'">
          {{ title }}
        </h2>
      </div>
      <div class="flex flex-col gap-3 p-4">
        <div
          v-for="(row, rowIndex) in rows"
          :key="rowIndex"
          class="grid gap-3"
          :style="{ gridTemplateColumns: `repeat(${row.length}, minmax(0, 1fr))` }"
        >
          <div
            v-for="slot in row"
            :key="slot"
            class="flex min-h-32 min-w-0 flex-col rounded-md border bg-bg"
            :class="current === slot ? 'border-primary shadow-[0_0_0_1px_var(--primary)]' : 'border-line'"
            :draggable="!readonly && blockAt(slot) !== undefined"
            @dragstart="dragged = slot"
            @dragend="dragged = null"
            @dragover.prevent
            @drop.prevent="onDrop(slot)"
          >
            <div class="flex items-center gap-2 border-b border-line px-3 py-2 text-sm font-[650]">
              <UiIcon v-if="!readonly && blockAt(slot)" name="grip" class="size-4 cursor-grab text-fg-subtle" />
              <span
                class="inline-flex size-5 items-center justify-center rounded-full bg-surface text-xs text-fg-muted"
                >{{ slot }}</span
              >
              <template v-if="blockAt(slot)">
                <UiIcon :name="pageBlockType(blockAt(slot)!.type).icon" class="size-4 text-fg-subtle" />
                <span class="truncate">{{ t(pageBlockType(blockAt(slot)!.type).label) }}</span>
                <UiDropdown
                  v-if="!readonly"
                  class="ml-auto"
                  :label="t('page.content.block_actions', { slot })"
                  icon="dots"
                  icon-only
                  variant="ghost"
                  size="sm"
                >
                  <UiDropdownItem
                    v-for="target in slots.filter((other) => other !== slot)"
                    :key="target"
                    icon="arrows-sort"
                    @select="swap(slot, target)"
                  >
                    {{ t('page.content.block_move', { slot: target }) }}
                  </UiDropdownItem>
                  <UiDropdownItem icon="trash" danger @select="removeBlock(blockAt(slot)!)">
                    {{ t('page.content.block_delete') }}
                  </UiDropdownItem>
                </UiDropdown>
              </template>
              <span v-else class="font-normal text-fg-muted">{{ t('page.content.slot_empty') }}</span>
            </div>
            <button
              v-if="blockAt(slot)"
              type="button"
              class="ui-ring flex-1 cursor-pointer rounded-b-md px-3 py-2.5 text-left"
              :aria-label="t('page.content.block_open', { slot, type: t(pageBlockType(blockAt(slot)!.type).label) })"
              :aria-pressed="current === slot"
              @click="current = slot"
            >
              <component :is="summaries.get(blockAt(slot)!.type)" :block="blockAt(slot)!" />
            </button>
            <div v-else class="flex flex-1 flex-col items-start justify-center gap-2 px-3 py-2.5">
              <template v-if="!readonly">
                <span class="text-xs text-fg-subtle">{{ t('page.content.slot_add') }}</span>
                <div class="flex flex-wrap gap-1.5">
                  <UiButton
                    v-for="type in addable"
                    :key="type.type"
                    size="sm"
                    :icon="type.icon"
                    @click="addBlock(slot, type.type)"
                  >
                    {{ t(type.label) }}
                  </UiButton>
                </div>
              </template>
              <span v-else class="text-sm text-fg-subtle">{{ t('page.content.slot_empty') }}</span>
            </div>
          </div>
        </div>
        <p class="m-0 flex items-center gap-1.5 text-xs text-fg-subtle">
          <UiIcon name="info" class="size-3.5" />
          {{ readonly ? t('page.content.plan_readonly') : t('page.content.plan_help') }}
        </p>
      </div>
    </section>

    <section v-if="opened" class="rounded-lg border border-line" aria-labelledby="page-block-editor-title">
      <header class="flex items-center gap-2 border-b border-line px-4 py-3">
        <h3 id="page-block-editor-title" class="m-0 flex items-center gap-2 text-base font-[650]">
          <span class="inline-flex size-5 items-center justify-center rounded-full bg-surface text-xs text-fg-muted">{{
            opened.slot
          }}</span>
          <UiIcon :name="pageBlockType(opened.type).icon" class="size-4 text-fg-subtle" />
          {{ t(pageBlockType(opened.type).label) }}
        </h3>
        <span class="ml-auto flex items-center gap-1.5 text-xs text-fg-muted">
          <UiIcon name="globe" class="size-3.5" />
          {{
            pageBlockType(opened.type).translated ? localeName(locale, bootstrap.locale) : t('page.content.all_locales')
          }}
        </span>
      </header>
      <div class="p-4">
        <component
          :is="editors.get(opened.type)"
          :key="`${opened.slot}-${opened.type}`"
          :block="opened"
          :index="indexOf(opened)"
          :readonly="readonly"
        />
      </div>
    </section>
  </div>
</template>
