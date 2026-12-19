<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Barre d'actions de l'éditeur de page, collée en bas : retour, état de la sauvegarde automatique, actions
 * principales selon l'état de la page et les droits (enregistrer, publier, soumettre, valider, refuser, retirer) et
 * menu « Plus » (voir en ligne, abandonner le brouillon, activer, archiver, supprimer)
 */
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { UiButton, UiDropdown, UiDropdownItem, UiDropdownSeparator } from '@ui';
import { notify } from '@/vue/Composables/Global/toast';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import { formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';
import { usePageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';
import PageRefuseDialog from '@admin/Modules/Page/PageRefuseDialog.vue';
import type { AdminPageValidationDecision } from '@/ts/Admin/Api/AdminPage.type';

const props = defineProps<{ formId: string }>();

const { t, bootstrap } = useAdminContext();
const { confirm } = useConfirm();
const route = useRoute();
const router = useRouter();
const { editor, locale } = usePageEditor();
const page = computed(() => editor.page.value);
const busy = computed(() => editor.busy.value);
const isNew = computed(() => editor.id.value === null);
const refusing = ref(false);

const label = (): string => page.value?.title ?? '';
const link = computed(() => page.value?.links.find((item) => item.locale === locale.value) ?? page.value?.links[0]);
const pending = computed(() => page.value?.validationStatus === 'pending');
const editable = computed(() => !isNew.value && !editor.readOnly.value);
const live = computed(() => page.value?.status === 'publish');

const back = (): void => void router.push({ name: 'page_index', query: route.query });

const autosaveText = computed(() => {
  switch (editor.autosave.value) {
    case 'pending':
      return t('page.actions.autosave_pending');
    case 'saved':
      return t('page.actions.autosave_saved', { date: formatDateTime(editor.autosavedAt.value, bootstrap.locale) });
    case 'error':
      return t('page.actions.autosave_error');
    default:
      return editor.dirty.value ? t('page.actions.dirty') : t('page.actions.clean');
  }
});

const publish = async (): Promise<void> => {
  const ok = await confirm({
    title: t('page.dialog.publish_title', { label: label() }),
    message: live.value ? t('page.dialog.publish_draft_text') : t('page.dialog.publish_text'),
    confirmLabel: t('page.dialog.publish_confirm'),
    confirmIcon: 'globe',
  });
  if (ok && (await editor.publish())) notify('success', t('page.notify.published', { label: label() }));
};

const decide = async (decision: AdminPageValidationDecision, reason?: string): Promise<void> => {
  if (decision === 'submit' || decision === 'approve') {
    const submitting = decision === 'submit';
    const ok = await confirm({
      title: submitting
        ? t('page.dialog.submit_title', { label: label() })
        : t('page.dialog.approve_title', { label: label() }),
      message: submitting ? t('page.dialog.submit_text') : t('page.dialog.approve_text'),
      confirmLabel: submitting ? t('page.dialog.submit_confirm') : t('page.dialog.approve_confirm'),
      confirmIcon: submitting ? 'send' : 'check',
    });
    if (!ok) return;
  }
  if (await editor.decide(decision, reason)) {
    refusing.value = false;
    const messages: Record<AdminPageValidationDecision, string> = {
      submit: t('page.notify.submitted', { label: label() }),
      withdraw: t('page.notify.withdrawn', { label: label() }),
      approve: t('page.notify.approved', { label: label() }),
      refuse: t('page.notify.refused', { label: label() }),
    };
    notify('success', messages[decision]);
  }
};

const discard = async (): Promise<void> => {
  const ok = await confirm({
    title: t('page.dialog.discard_title'),
    message: t('page.dialog.discard_text'),
    tone: 'danger',
    confirmLabel: t('page.dialog.discard_confirm'),
    confirmIcon: 'eraser',
  });
  if (ok && (await editor.discardDraft())) notify('success', t('page.notify.draft_discarded', { label: label() }));
};

const toggle = async (): Promise<void> => {
  const disabling = !page.value!.disabled;
  if (disabling) {
    const ok = await confirm({
      title: t('page.dialog.confirm_disable', { label: label() }),
      tone: 'danger',
      confirmLabel: t('page.dialog.disable_confirm'),
      confirmIcon: 'ban',
    });
    if (!ok) return;
  }
  if (await editor.patchState({ disabled: disabling })) {
    notify(
      'success',
      disabling ? t('page.notify.disabled', { label: label() }) : t('page.notify.enabled', { label: label() })
    );
  }
};

const archive = async (): Promise<void> => {
  const ok = await confirm({
    title: t('page.dialog.confirm_archive', { label: label() }),
    tone: 'danger',
    confirmLabel: t('page.dialog.archive_confirm'),
    confirmIcon: 'archive',
  });
  if (ok && (await editor.patchState({ status: 'archived' }))) {
    notify('success', t('page.notify.archived', { label: label() }));
  }
};

const remove = async (): Promise<void> => {
  const ok = await confirm({
    title: t('page.dialog.confirm_delete', { label: label() }),
    message: t('page.dialog.delete_text', { count: page.value?.commentCount ?? 0 }),
    tone: 'danger',
    confirmLabel: t('page.dialog.delete_confirm'),
    confirmIcon: 'trash',
  });
  if (!ok || !(await editor.remove())) return;
  notify('success', t('page.notify.deleted', { label: label() }));
  await router.push({ name: 'page_index', query: route.query });
};

const canDisable = computed(
  () => !!page.value && page.value.permissions.disable && !page.value.landingPage && page.value.status !== 'archived'
);
const canArchive = computed(
  () => !!page.value && editable.value && !page.value.landingPage && page.value.status !== 'archived'
);
const canDelete = computed(() => !!page.value && page.value.permissions.delete && !page.value.landingPage);
const hasMore = computed(
  () =>
    !!page.value &&
    (live.value || (page.value.hasDraft && editable.value) || canDisable.value || canArchive.value || canDelete.value)
);
</script>

<template>
  <div
    class="sticky bottom-4 z-20 flex flex-wrap items-center gap-2.5 rounded-lg bg-raised py-2.5 pr-3 pl-3 shadow-overlay"
  >
    <UiButton size="sm" icon="chevron-left" @click="back">{{ t('page.actions.back') }}</UiButton>
    <span v-if="isNew || editable" class="flex items-center gap-2 text-sm text-fg-muted" role="status">
      <span
        class="size-2 rounded-full"
        :class="{
          'bg-warning': editor.autosave.value === 'pending' || (editor.autosave.value === 'idle' && editor.dirty.value),
          'bg-danger': editor.autosave.value === 'error',
          'bg-success': editor.autosave.value === 'saved' || (editor.autosave.value === 'idle' && !editor.dirty.value),
        }"
        aria-hidden="true"
      ></span>
      {{ autosaveText }}
    </span>
    <div class="ml-auto flex flex-wrap items-center gap-2">
      <UiDropdown v-if="hasMore" :label="t('page.actions.more')" icon="dots" size="sm" placement="top-end">
        <UiDropdownItem v-if="live && link?.url" icon="external" :href="link.url">
          {{ t('page.actions.view_online') }}
        </UiDropdownItem>
        <UiDropdownItem v-if="page?.hasDraft && editable" icon="eraser" @select="discard">
          {{ t('page.actions.discard') }}
        </UiDropdownItem>
        <UiDropdownItem v-if="canDisable" :icon="page?.disabled ? 'check-circle' : 'ban'" @select="toggle">
          {{ page?.disabled ? t('page.actions.enable') : t('page.actions.disable') }}
        </UiDropdownItem>
        <UiDropdownItem v-if="canArchive" icon="archive" @select="archive">{{
          t('page.actions.archive')
        }}</UiDropdownItem>
        <template v-if="canDelete">
          <UiDropdownSeparator />
          <UiDropdownItem icon="trash" danger @select="remove">{{ t('page.actions.delete') }}</UiDropdownItem>
        </template>
      </UiDropdown>
      <UiButton
        v-if="page && page.status !== 'archived' && link"
        size="sm"
        icon="eye"
        :href="link.preview"
        target="_blank"
        rel="noopener"
      >
        {{ t('page.actions.preview') }}
      </UiButton>
      <template v-if="isNew">
        <UiButton type="submit" :form="props.formId" size="sm" variant="primary" icon="check" :loading="busy">
          {{ t('page.actions.create') }}
        </UiButton>
      </template>
      <template v-else-if="page && pending && page.can.validate">
        <UiButton size="sm" variant="danger-soft" icon="x-circle" :disabled="busy" @click="refusing = true">
          {{ t('page.actions.refuse') }}
        </UiButton>
        <UiButton size="sm" variant="primary" icon="check" :loading="busy" @click="decide('approve')">
          {{ t('page.actions.approve') }}
        </UiButton>
      </template>
      <template v-else-if="page && pending">
        <UiButton v-if="page.permissions.edit" size="sm" icon="undo" :loading="busy" @click="decide('withdraw')">
          {{ t('page.actions.withdraw') }}
        </UiButton>
      </template>
      <template v-else-if="page && editable">
        <UiButton type="submit" :form="props.formId" size="sm" icon="check" :loading="busy">
          {{ live ? t('page.actions.save_draft') : t('page.actions.save') }}
        </UiButton>
        <UiButton
          v-if="page.can.publish"
          size="sm"
          variant="primary"
          icon="globe"
          :disabled="busy || !editor.publishable.value"
          @click="publish"
        >
          {{ live ? t('page.actions.publish_draft') : t('page.actions.publish') }}
        </UiButton>
        <UiButton
          v-else-if="page.can.submit"
          size="sm"
          variant="primary"
          icon="send"
          :disabled="busy || !editor.publishable.value"
          @click="decide('submit')"
        >
          {{ t('page.actions.submit') }}
        </UiButton>
      </template>
    </div>
    <PageRefuseDialog v-model:open="refusing" :busy="busy" @refuse="decide('refuse', $event)" />
  </div>
</template>
