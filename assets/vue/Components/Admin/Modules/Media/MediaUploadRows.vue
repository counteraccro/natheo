<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Envois en cours, en erreur ou en double d'une file d'envoi, avec leurs actions ; un envoi terminé disparaît
 */
import { computed } from 'vue';
import { UiButton, UiProgress } from '@ui';
import { useEditorContext } from '@/vue/Composables/Admin/useAdminContext';
import type { MediaUpload } from '@/vue/Composables/Admin/Media/useMediaUpload';

const props = defineProps<{ upload: MediaUpload }>();

const { t } = useEditorContext();
const uploads = computed(() => props.upload.items.filter((item) => item.status !== 'done'));
</script>

<template>
  <ul v-if="uploads.length" class="m-0 grid list-none gap-2 p-0" :aria-label="t('media.upload.label')">
    <li v-for="item in uploads" :key="item.id" class="grid gap-1 rounded-md bg-surface px-3 py-2 text-[13px]">
      <span class="flex items-center gap-2">
        <span class="min-w-0 flex-1 truncate font-medium">{{ item.file.name }}</span>
        <UiButton
          v-if="item.status === 'error' && item.retry"
          size="sm"
          variant="ghost"
          icon="refresh"
          @click="upload.retry(item)"
        >
          {{ t('media.upload.retry') }}
        </UiButton>
        <UiButton
          v-if="item.status === 'duplicate'"
          size="sm"
          variant="ghost"
          icon="upload"
          @click="upload.addDuplicate(item)"
        >
          {{ t('media.upload.duplicate_add') }}
        </UiButton>
        <UiButton
          v-if="item.status === 'error' || item.status === 'duplicate'"
          size="sm"
          variant="ghost"
          icon="close"
          :aria-label="t('media.upload.close')"
          @click="upload.dismiss(item)"
        />
      </span>
      <UiProgress
        v-if="item.status === 'run' || item.status === 'wait'"
        :value="item.progress"
        :label="t('media.upload.progress_label', { name: item.file.name })"
      />
      <span v-else-if="item.status === 'duplicate'" class="text-warning">{{
        t('media.upload.duplicate_unknown')
      }}</span>
      <span v-else-if="item.error" class="text-danger">{{ item.error }}</span>
    </li>
  </ul>
</template>
