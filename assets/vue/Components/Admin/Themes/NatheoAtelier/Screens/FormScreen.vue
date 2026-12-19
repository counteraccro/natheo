<script setup lang="ts" generic="T extends ScreenItem">
/**
 * @author Gourdon Aymeric
 * @version 1.4
 * Rendu Natheo-Atelier d'un écran de formulaire, dans le volet : actions en haut (celles du module comprises), sections séparées par des filets,
 * sections wide après les autres, titre au-dessus du contenu, informations de l'élément en pied ; lien de retour à la
 * liste sur écran étroit
 */
import { computed, useId } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { UiAlert, UiButton, UiErrorSummary, UiForm, UiIcon, UiSkeleton } from '@ui';
import ScreenFormFields from '@admin/App/Screen/ScreenFormFields.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useFormMeta } from '@/vue/Composables/Admin/Screen/useFormMeta';
import { useScreenGroup } from '@/vue/Composables/Admin/Screen/useScreenGroup';
import type { AdminScreenProps } from '@/ts/Admin/Theme/AdminTheme.type';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { ScreenItem } from '@/ts/Admin/Screen/Screen.type';

const props = defineProps<AdminScreenProps<FormScreenState<T>>>();

const { t } = useAdminContext();
const router = useRouter();
const route = useRoute();
const group = useScreenGroup();
const descriptor = props.screen.descriptor;
const { data, errors, loading, saving, conflict } = props.screen.resource;
const {
  isNew,
  title,
  description,
  sections,
  wideSections,
  canEdit,
  canDelete,
  deleteLabel,
  dirty,
  actions,
  running,
  dialog,
} = props.screen;
const meta = useFormMeta(props.screen);
const formId = useId();
const backHref = computed(() => router.resolve({ name: descriptor.back, query: route.query }).href);
</script>

<template>
  <div class="max-w-[760px] px-10 pt-[26px] pb-10 max-md:p-5">
    <a
      :href="backHref"
      class="mb-3 hidden items-center gap-1.5 font-semibold text-fg-muted no-underline max-[860px]:inline-flex"
    >
      <UiIcon name="chevron-left" class="size-4" />
      {{ group ? t(group.descriptor.title) : t('admin_app.screen.form_back') }}
    </a>

    <div class="flex flex-wrap items-start gap-4 pb-5">
      <div class="min-w-0 flex-1 basis-[280px]">
        <h1 class="m-0 text-[22px] leading-tight font-[650] tracking-[-0.01em]">{{ title }}</h1>
        <p v-if="description" class="m-0 mt-1.5 max-w-[60ch] text-fg-muted">{{ description }}</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <span v-if="canEdit" class="mr-1 inline-flex items-center gap-1.5 text-[13px] text-fg-subtle" role="status">
          <span class="size-2 rounded-full" :class="dirty ? 'bg-warning' : 'bg-success'" aria-hidden="true" />
          {{ dirty ? t('admin_app.screen.form_dirty') : t('admin_app.screen.form_clean') }}
        </span>
        <UiButton
          v-if="canDelete"
          size="sm"
          variant="danger-soft"
          icon="trash"
          :disabled="saving"
          @click="screen.remove()"
        >
          {{ deleteLabel }}
        </UiButton>
        <UiButton
          v-for="action in actions"
          :key="action.id"
          size="sm"
          :icon="action.icon"
          :loading="running === action.id"
          @click="screen.runAction(action.id)"
        >
          {{ action.label }}
        </UiButton>
        <UiButton
          v-if="canEdit"
          type="submit"
          :form="formId"
          size="sm"
          variant="primary"
          icon="check"
          :loading="saving"
          :disabled="loading"
        >
          {{ isNew ? t('admin_app.screen.form_create') : t('admin_app.screen.form_save') }}
        </UiButton>
      </div>
    </div>
    <component :is="dialog" v-if="dialog" :screen="screen" @close="screen.closeDialog()" />

    <UiForm :id="formId" :errors="errors" @submit="screen.save()">
      <UiAlert v-if="conflict" variant="warning" :title="t('admin_app.resource.conflict_title')">
        {{ t('admin_app.resource.conflict_text') }}
        <template #action>
          <UiButton size="sm" icon="refresh" @click="screen.reload()">{{ t('admin_app.screen.form_reload') }}</UiButton>
        </template>
      </UiAlert>
      <UiAlert v-if="!loading && data && !canEdit" variant="info">{{ t('admin_app.screen.form_read_only') }}</UiAlert>
      <UiErrorSummary />

      <template v-if="loading || !data">
        <div
          v-for="section in [...sections, ...wideSections]"
          :key="section.title"
          class="border-t border-line py-[22px]"
        >
          <UiSkeleton :lines="3" />
        </div>
      </template>
      <section
        v-for="section in sections"
        v-else
        :key="section.title"
        class="grid grid-cols-[200px_minmax(0,1fr)] gap-6 border-t border-line py-[22px] max-[860px]:grid-cols-1 max-[860px]:gap-3"
      >
        <div>
          <h2 class="m-0 text-sm font-[650]">{{ t(section.title) }}</h2>
          <p v-if="section.description" class="m-0 mt-1 text-[13px] text-fg-subtle">{{ t(section.description) }}</p>
        </div>
        <div class="flex min-w-0 flex-col gap-4">
          <ScreenFormFields :screen="screen" :fields="section.fields" />
        </div>
      </section>
      <template v-if="!loading && data">
        <section
          v-for="section in wideSections"
          :key="section.title"
          class="grid gap-3.5 border-t border-line py-[22px]"
        >
          <div>
            <h2 class="m-0 text-sm font-[650]">{{ t(section.title) }}</h2>
            <p v-if="section.description" class="m-0 mt-1 text-[13px] text-fg-subtle">{{ t(section.description) }}</p>
          </div>
          <div class="flex min-w-0 flex-col gap-4">
            <ScreenFormFields :screen="screen" :fields="section.fields" placement="pane" />
          </div>
        </section>
      </template>
    </UiForm>

    <dl
      v-if="!isNew && data && meta.length"
      class="m-0 flex flex-wrap gap-x-8 gap-y-2 border-t border-line pt-[18px]"
      :aria-label="t('admin_app.screen.meta_title')"
    >
      <div v-for="item in meta" :key="item.name" class="grid gap-0.5">
        <dt class="text-[12.5px] text-fg-subtle">{{ item.label }}</dt>
        <dd class="m-0 text-[13.5px] font-semibold [overflow-wrap:anywhere]" :title="item.title">
          <a v-if="item.href" :href="item.href" class="ui-ring rounded-sm text-primary underline underline-offset-3">{{
            item.value
          }}</a>
          <template v-else>{{ item.value }}</template>
        </dd>
      </div>
    </dl>
  </div>
</template>
