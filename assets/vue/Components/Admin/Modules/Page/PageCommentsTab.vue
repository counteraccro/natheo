<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Onglet Commentaires : ouverture des commentaires sur la page et statut d'un nouveau commentaire
 */
import { computed } from 'vue';
import { UiField, UiSelect, UiSwitch } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { usePageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';

const { t } = useAdminContext();
const { editor } = usePageEditor();
const form = computed(() => editor.form.value!);
const readonly = computed(() => editor.readOnly.value);
const rules = computed(() => [
  { value: 'wait_validation', label: t('page.comments.rule_wait') },
  { value: 'validate', label: t('page.comments.rule_direct') },
]);
</script>

<template>
  <div class="flex flex-col gap-5">
    <UiSwitch
      v-model="form.comments.open"
      :label="t('page.comments.open')"
      :description="t('page.comments.open_help')"
      :disabled="readonly"
    />
    <UiField :label="t('page.comments.rule')" name="comments.rule">
      <UiSelect
        v-model="form.comments.rule"
        :options="rules"
        :disabled="readonly || !form.comments.open"
        class="max-w-90"
      />
    </UiField>
    <p v-if="editor.page.value" class="m-0 text-sm text-fg-muted">
      {{ t('page.comments.count', { count: editor.page.value.commentCount }) }}
    </p>
  </div>
</template>
