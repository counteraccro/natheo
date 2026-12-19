<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bandeaux de l'éditeur de page : lecture seule, validation en attente ou refusée, brouillon d'une page en ligne,
 * sauvegarde automatique plus récente à restaurer, conflit d'enregistrement
 */
import { computed } from 'vue';
import { UiAlert, UiButton } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';
import { usePageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';

const { t, bootstrap } = useAdminContext();
const { editor } = usePageEditor();
const page = computed(() => editor.page.value);
const draft = computed(() => editor.draft.value);
const validation = computed(() => page.value?.validation ?? null);
const date = (iso: string | null | undefined): string => formatDateTime(iso, bootstrap.locale);
</script>

<template>
  <UiAlert v-if="editor.conflict.value" variant="warning" :title="t('admin_app.resource.conflict_title')">
    {{ t('admin_app.resource.conflict_text') }}
    <template #action>
      <UiButton size="sm" icon="refresh" @click="editor.load()">{{ t('page.notes.reload') }}</UiButton>
    </template>
  </UiAlert>
  <template v-if="page">
    <UiAlert v-if="page.status === 'archived'" variant="info" :title="t('page.notes.archived_title')">
      {{ t('page.notes.archived_text') }}
    </UiAlert>
    <UiAlert v-else-if="!page.permissions.edit" variant="info" :title="t('page.notes.forbidden_title')">
      {{ t('page.notes.forbidden_text', { login: page.author?.login ?? t('page.editor.author_deleted_inline') }) }}
    </UiAlert>
    <UiAlert
      v-if="page.validationStatus === 'pending'"
      variant="warning"
      :title="
        page.can.validate
          ? t('page.notes.pending_validator_title', {
              login: validation?.user?.login ?? t('page.editor.author_deleted'),
            })
          : t('page.notes.pending_title')
      "
    >
      {{
        page.can.validate
          ? t('page.notes.pending_validator_text', { date: date(validation?.at) })
          : t('page.notes.pending_text', { date: date(validation?.at) })
      }}
    </UiAlert>
    <UiAlert
      v-else-if="page.validationStatus === 'refused'"
      variant="danger"
      :title="
        t('page.notes.refused_title', {
          login: validation?.user?.login ?? t('page.editor.author_deleted_inline'),
          date: date(validation?.at),
        })
      "
    >
      <template v-if="validation?.comment">
        <span class="block">{{ t('page.notes.refused_reason') }}</span>
        <q class="mt-1 block whitespace-pre-line">{{ validation.comment }}</q>
      </template>
      <template v-else>{{ t('page.notes.refused_text') }}</template>
    </UiAlert>
    <UiAlert v-if="page.status === 'publish' && draft" variant="info" :title="t('page.notes.draft_title')">
      {{
        t('page.notes.draft_text', {
          login: draft.author?.login ?? t('page.editor.author_deleted_inline'),
          date: date(draft.updatedAt),
          online: date(page.updatedAt),
        })
      }}
    </UiAlert>
    <UiAlert v-else-if="page.status === 'publish' && !editor.readOnly.value" variant="info">
      {{ t('page.notes.online_text') }}
    </UiAlert>
  </template>
  <UiAlert v-if="editor.newerRevision.value" variant="info" :title="t('page.notes.revision_title')">
    {{
      t('page.notes.revision_text', {
        date: date(editor.newerRevision.value.createdAt),
        login: editor.newerRevision.value.author?.login ?? t('page.editor.author_deleted_inline'),
      })
    }}
    <template #action>
      <div class="flex gap-2">
        <UiButton size="sm" @click="editor.dismissRevision()">{{ t('page.notes.revision_ignore') }}</UiButton>
        <UiButton
          size="sm"
          variant="primary"
          icon="refresh"
          :disabled="editor.busy.value"
          @click="editor.restore(editor.newerRevision.value.id)"
        >
          {{ t('page.notes.revision_restore') }}
        </UiButton>
      </div>
    </template>
  </UiAlert>
</template>
