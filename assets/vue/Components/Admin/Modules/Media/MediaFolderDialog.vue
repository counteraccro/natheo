<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Création d'un dossier dans le dossier ouvert ou renommage d'un dossier ; erreurs de l'API sous le champ
 */
import { computed, ref, watch } from 'vue';
import { UiButton, UiDialog, UiField, UiForm, UiInput, notify, useFormErrors, violationsFrom } from '@ui';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useMediaScreen } from '@/vue/Composables/Admin/Media/mediaScreen';
import { FOLDER_COLLECTION } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import type { AdminMediaFolder } from '@/ts/Admin/Api/AdminMedia.type';

const props = defineProps<{ folder: AdminMediaFolder | null }>();
const open = defineModel<boolean>('open', { default: false });

const { t, api } = useAdminContext();
const { explorer, actions } = useMediaScreen();
const name = ref('');
const saving = ref(false);
const errors = useFormErrors();
const formId = 'media-folder-form';
const parent = computed(() => explorer.currentFolder.value);

watch(open, (value) => {
  if (!value) return;
  name.value = props.folder?.name ?? '';
  errors.clearAll();
});

const submit = async (): Promise<void> => {
  saving.value = true;
  errors.clearAll();
  try {
    if (props.folder) {
      await api.patch(`${FOLDER_COLLECTION}/${props.folder.id}`, { name: name.value.trim() });
      notify('success', t('media.folder_dialog.renamed'));
    } else {
      await api.post(FOLDER_COLLECTION, {
        name: name.value.trim(),
        parent: actions.folderIri(explorer.place.value.folder),
      });
      notify('success', t('media.folder_dialog.created', { name: name.value.trim() }));
    }
    open.value = false;
    await explorer.refresh();
  } catch (caught) {
    const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
    if (error.status === 422) errors.set(violationsFrom(error.body));
    else notify('danger', error.title, error.detail ?? undefined);
  } finally {
    saving.value = false;
  }
};
</script>

<template>
  <UiDialog
    v-model:open="open"
    :title="folder ? t('media.folder_dialog.rename_title') : t('media.folder_dialog.create_title')"
    size="sm"
  >
    <p v-if="!folder" class="m-0 text-fg-muted">
      {{ t('media.folder_dialog.create_in', { folder: parent?.name ?? t('media.explorer.root') }) }}
    </p>
    <UiForm :id="formId" :errors="errors" id-prefix="media-folder" @submit.prevent="submit">
      <UiField
        :label="t('media.folder_dialog.name')"
        name="name"
        required
        :help="folder ? t('media.folder_dialog.rename_help') : undefined"
      >
        <UiInput v-model="name" :maxlength="150" autofocus />
      </UiField>
    </UiForm>
    <template #footer>
      <UiButton size="sm" @click="open = false">{{ t('media.folder_dialog.cancel') }}</UiButton>
      <UiButton size="sm" variant="primary" type="submit" :form="formId" icon="check" :loading="saving">
        {{ folder ? t('media.folder_dialog.rename') : t('media.folder_dialog.create') }}
      </UiButton>
    </template>
  </UiDialog>
</template>
