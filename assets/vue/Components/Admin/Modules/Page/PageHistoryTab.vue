<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Onglet Historique : sauvegardes automatiques de la page, la plus récente en premier ; restaurer en charge une dans
 * le formulaire, à enregistrer ensuite
 */
import { onMounted, ref, shallowRef, watch } from 'vue';
import { UiButton, UiIcon, UiSkeleton } from '@ui';
import { notify } from '@/vue/Composables/Global/toast';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';
import { usePageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';
import type { AdminPageRevision } from '@/ts/Admin/Api/AdminPage.type';

const { t, bootstrap } = useAdminContext();
const { editor } = usePageEditor();
const items = shallowRef<AdminPageRevision[]>([]);
const loading = ref(true);

const load = async (): Promise<void> => {
  loading.value = true;
  try {
    items.value = await editor.revisions();
  } catch {
    items.value = [];
  } finally {
    loading.value = false;
  }
};

onMounted(load);
watch(editor.autosavedAt, load);

const restore = async (revision: AdminPageRevision): Promise<void> => {
  if (await editor.restore(revision.id)) {
    notify(
      'info',
      t('page.notify.revision_restored', { date: formatDateTime(revision.createdAt, bootstrap.locale) }),
      t('page.notify.revision_restored_text')
    );
  }
};
</script>

<template>
  <div class="flex flex-col gap-4">
    <p class="m-0 text-sm text-fg-muted">{{ t('page.history.help') }}</p>
    <UiSkeleton v-if="loading" :lines="4" />
    <p v-else-if="!items.length" class="m-0 flex items-center gap-2 text-sm text-fg-muted">
      <UiIcon name="clock" class="size-4" />{{ t('page.history.empty') }}
    </p>
    <ol v-else class="m-0 flex list-none flex-col gap-2 p-0">
      <li
        v-for="revision in items"
        :key="revision.id"
        class="flex flex-wrap items-center gap-3 rounded-md border border-line px-3.5 py-2.5"
      >
        <UiIcon name="clock" class="size-4 text-fg-subtle" />
        <span class="flex min-w-0 flex-1 flex-col">
          <b class="font-[650]">{{ formatDateTime(revision.createdAt, bootstrap.locale) }}</b>
          <small class="text-xs text-fg-muted">
            {{ t('page.history.by', { login: revision.author?.login ?? t('page.editor.author_deleted_inline') }) }}
          </small>
        </span>
        <UiButton
          v-if="!editor.readOnly.value"
          size="sm"
          icon="refresh"
          :disabled="editor.busy.value"
          @click="restore(revision)"
        >
          {{ t('page.history.restore') }}
        </UiButton>
      </li>
    </ol>
  </div>
</template>
