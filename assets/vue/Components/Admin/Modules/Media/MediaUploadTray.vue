<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * File d'envoi : progression de chaque fichier, erreurs avec « Réessayer », doublons à ajouter ou non
 */
import { computed, ref } from 'vue';
import { UiButton, UiIcon, UiProgress } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useMediaScreen } from '@/vue/Composables/Admin/Media/mediaScreen';
import { pathLabel } from '@/vue/Composables/Admin/Media/mediaFormat';
import type { UploadItem } from '@/vue/Composables/Admin/Media/useMediaUpload';

const { t } = useAdminContext();
const { upload, explorer } = useMediaScreen();
const open = ref(true);
const failed = computed(() => upload.items.filter((item) => item.status === 'error').length);

const statusText = (item: UploadItem): string =>
  ({
    wait: t('media.upload.status_wait'),
    run: `${item.progress} %`,
    done: t('media.upload.status_done'),
    error: t('media.upload.status_error'),
    duplicate: t('media.upload.status_duplicate'),
  })[item.status];
const STATUS_CLASSES: Record<string, string> = {
  done: 'text-success',
  error: 'text-danger',
  duplicate: 'text-warning',
};

const showDuplicate = (item: UploadItem): void => {
  if (!item.duplicateOf) return;
  void explorer.go(
    {
      folder: item.duplicateOf.folderPath[item.duplicateOf.folderPath.length - 1]?.id ?? null,
      search: '',
      trash: false,
      media: item.duplicateOf.id,
    },
    true
  );
};
</script>

<template>
  <div
    v-if="upload.items.length"
    class="fixed right-4 bottom-4 z-[55] w-[360px] overflow-hidden rounded-xl bg-raised shadow-lg"
    role="region"
    :aria-label="t('media.upload.label')"
  >
    <div class="flex items-center gap-2.5 border-b border-line py-[11px] pr-3 pl-4">
      <b class="flex-1 text-[13.5px] font-[650]" role="status">
        {{
          upload.running.value
            ? t('media.upload.progress', { done: upload.doneCount.value, total: upload.items.length })
            : t('media.upload.finished', { done: upload.doneCount.value, failed })
        }}
      </b>
      <UiButton
        size="sm"
        variant="ghost"
        :icon="open ? 'arrow-down' : 'arrow-up'"
        :aria-label="open ? t('media.upload.collapse') : t('media.upload.expand')"
        :aria-expanded="open"
        @click="open = !open"
      />
      <UiButton
        v-if="!upload.running.value"
        size="sm"
        variant="ghost"
        icon="close"
        :aria-label="t('media.upload.close')"
        @click="upload.clear()"
      />
    </div>
    <ul v-if="open" class="m-0 max-h-[260px] list-none overflow-auto py-1.5">
      <li
        v-for="item in upload.items"
        :key="item.id"
        class="grid grid-cols-[1fr_auto] gap-x-2.5 gap-y-1 px-4 py-2 text-[13px]"
      >
        <span class="truncate font-[550]">{{ item.file.name }}</span>
        <span class="inline-flex items-center gap-1 text-xs text-fg-subtle" :class="STATUS_CLASSES[item.status]">
          <UiIcon v-if="item.status === 'done'" name="check" class="size-3.5" />{{ statusText(item) }}
        </span>
        <UiProgress
          v-if="item.status === 'run' || item.status === 'wait'"
          class="col-span-2"
          :label="t('media.upload.progress_label', { name: item.file.name })"
          :value="item.progress"
        />
        <div v-if="item.status === 'duplicate'" class="col-span-2 text-[12.5px] text-fg-muted">
          <template v-if="item.duplicateOf">
            {{ t('media.upload.duplicate_text') }}
            <button
              type="button"
              class="ui-ring rounded-sm font-semibold text-primary hover:underline"
              @click="showDuplicate(item)"
            >
              {{ item.duplicateOf.title }}
            </button>
            ({{ pathLabel(item.duplicateOf.folderPath, t('media.explorer.root')) }}).
          </template>
          <template v-else>{{ t('media.upload.duplicate_unknown') }}</template>
          <span class="mt-2 flex gap-1.5">
            <UiButton size="sm" @click="upload.dismiss(item)">{{ t('media.upload.duplicate_skip') }}</UiButton>
            <UiButton size="sm" icon="upload" @click="upload.addDuplicate(item)">{{
              t('media.upload.duplicate_add')
            }}</UiButton>
          </span>
        </div>
        <p v-if="item.status === 'error'" class="col-span-2 m-0 text-[12.5px] text-danger">
          {{ item.error }}
          <button
            v-if="item.retry"
            type="button"
            class="ui-ring rounded-sm font-semibold text-primary hover:underline"
            @click="upload.retry(item)"
          >
            {{ t('media.upload.retry') }}
          </button>
        </p>
      </li>
    </ul>
  </div>
</template>
