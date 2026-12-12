<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Aperçu de l'email dans son gabarit, avec le texte de la langue ouverte, enregistré ou non
 */
import { onMounted, ref, watch } from 'vue';
import { UiAlert, UiButton, UiDialog, UiSkeleton } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { mailTestBody } from '@admin/Modules/Mail/screens';
import { writeMailPreview } from '@/vue/Composables/Admin/Mail/mailPreviewFrame';
import type { AdminMail, AdminMailPreview } from '@/ts/Admin/Api/AdminMail.type';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';

const props = defineProps<{ screen: FormScreenState<AdminMail> }>();
const emit = defineEmits<{ close: [] }>();

const { t, api, bootstrap } = useAdminContext();
const open = ref(true);
const locale = props.screen.activeLocale.value;
const preview = ref<AdminMailPreview | null>(null);
const error = ref<string | null>(null);
const frame = ref<HTMLIFrameElement | null>(null);

watch(frame, (element) => {
  if (element === null || preview.value === null) return;
  const html = preview.value.html;
  // Le document vide de l'iframe est prêt après son chargement
  element.addEventListener('load', () => writeMailPreview(element, html), { once: true });
});

onMounted(async () => {
  const mail = props.screen.resource.data.value as AdminMail;
  try {
    preview.value = await api.post<AdminMailPreview>(
      '/admin/mail_previews',
      mailTestBody(mail, { iri: (collection, id) => `${bootstrap.api.prefix}${collection}/${id}`, locale })
    );
  } catch (caught) {
    const failure = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
    error.value = failure.detail ?? failure.title;
  }
});
</script>

<template>
  <UiDialog
    v-model:open="open"
    size="xl"
    :title="t('mail.preview.title', { locale: localeName(locale, bootstrap.locale) })"
    @close="emit('close')"
  >
    <UiAlert v-if="error" variant="danger">{{ error }}</UiAlert>
    <template v-else-if="preview">
      <p class="m-0 text-sm text-fg-muted">
        {{ t('mail.preview.subject') }} <span class="font-semibold text-fg">{{ preview.subject }}</span>
      </p>
      <iframe
        :title="t('mail.preview.frame', { subject: preview.subject })"
        ref="frame"
        sandbox="allow-same-origin"
        srcdoc="<!DOCTYPE html><html><head></head><body></body></html>"
        class="h-[min(640px,65vh)] w-full rounded-md border border-line bg-surface"
      ></iframe>
    </template>
    <UiSkeleton v-else :lines="8" />
    <template #footer>
      <UiButton @click="open = false">{{ t('mail.preview.close') }}</UiButton>
    </template>
  </UiDialog>
</template>
