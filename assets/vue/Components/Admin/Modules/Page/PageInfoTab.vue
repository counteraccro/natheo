<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Onglet Informations : titre et adresse de la langue affichée (adresse tirée du titre, unicité vérifiée en direct),
 * catégorie, image d'en-tête choisie dans la médiathèque ou saisie, landing page
 */
import { computed, defineAsyncComponent, onBeforeUnmount, ref, watch } from 'vue';
import { UiButton, UiCheckbox, UiField, UiIcon, UiInput, UiSelect, UiSwitch } from '@ui';
import { notify } from '@/vue/Composables/Global/toast';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import { canPickMedia, type MediaPickerChoice } from '@/vue/Composables/Admin/Media/useMediaPicker';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { PAGE_CATEGORIES } from '@/vue/Composables/Admin/Page/pageStates';
import { PAGE_COLLECTION } from '@/vue/Composables/Admin/Page/pageSearch';
import { PAGE_LIMITS, slugify } from '@/vue/Composables/Admin/Page/pageContent';
import { usePageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';

const MediaPickerDialog = defineAsyncComponent(() => import('@admin/Modules/Media/Picker/MediaPickerDialog.vue'));

/** Délai de la vérification de l'adresse après la dernière frappe, en millisecondes */
const SLUG_CHECK_DELAY = 400;

const context = useAdminContext();
const { t, api, bootstrap } = context;
const { confirm } = useConfirm();
const { editor, locale, localeIndex } = usePageEditor();
const form = computed(() => editor.form.value!);
const page = computed(() => editor.page.value);
const readonly = computed(() => editor.readOnly.value);
const translation = computed(() => form.value.translations[localeIndex.value]);
const path = computed(() => `translations[${localeIndex.value}]`);
const language = computed(() => localeName(locale.value, bootstrap.locale));
const categories = computed(() =>
  PAGE_CATEGORIES.map((category) => ({ value: category.value, label: t(category.label) }))
);
const pickable = canPickMedia(context);
const picking = ref(false);

// Adresse construite à partir du titre : par défaut sur une nouvelle page ou quand elle suit déjà le titre
const auto = ref<Record<string, boolean>>(
  Object.fromEntries(
    form.value.translations.map((item) => [item.locale, item.slug === '' || item.slug === slugify(item.title)])
  )
);
watch(
  () => translation.value.title,
  (title) => {
    if (!auto.value[locale.value] || readonly.value) return;
    translation.value.slug = slugify(title);
    editor.errors.clear(`${path.value}.slug`);
  }
);
const setAuto = (value: boolean): void => {
  auto.value[locale.value] = value;
  if (value) translation.value.slug = slugify(translation.value.title);
};

type SlugState = 'idle' | 'checking' | 'free' | 'used';
const slugState = ref<SlugState>('idle');
const slugOwner = ref('');
let slugTimer: ReturnType<typeof setTimeout> | null = null;
let slugRequest: AbortController | null = null;

const checkSlug = async (slug: string, code: string): Promise<void> => {
  slugRequest?.abort();
  slugRequest = new AbortController();
  try {
    const result = await api.getCollection<AdminPage>(
      PAGE_COLLECTION,
      { slug, locale: code },
      { signal: slugRequest.signal }
    );
    const other = result.members.find((item) => item.id !== editor.id.value);
    slugState.value = other ? 'used' : 'free';
    slugOwner.value = other?.title ?? '';
  } catch {
    if (!slugRequest.signal.aborted) slugState.value = 'idle';
  }
};

watch(
  () => [translation.value.slug, locale.value] as const,
  ([slug, code]) => {
    if (slugTimer !== null) clearTimeout(slugTimer);
    if (readonly.value || slug.trim() === '') {
      slugState.value = 'idle';
      return;
    }
    slugState.value = 'checking';
    slugTimer = setTimeout(() => void checkSlug(slug.trim(), code), SLUG_CHECK_DELAY);
  },
  { immediate: true }
);
onBeforeUnmount(() => {
  if (slugTimer !== null) clearTimeout(slugTimer);
  slugRequest?.abort();
});

const publicPrefix = computed(() => `/${locale.value}/${form.value.category}/`);

const onChoose = (choice: MediaPickerChoice): void => {
  form.value.headerImage = choice.url;
};

const landingHelp = computed(() => {
  if (page.value?.landingPage) return t('page.info.landing_current');
  if (page.value?.status !== 'publish' || page.value.disabled) return t('page.info.landing_unpublished');
  return t('page.info.landing_help');
});
const landingDisabled = computed(
  () =>
    readonly.value ||
    page.value === null ||
    page.value.landingPage ||
    page.value.status !== 'publish' ||
    page.value.disabled
);

const setLanding = async (): Promise<void> => {
  const ok = await confirm({
    title: t('page.dialog.confirm_landing', { label: page.value?.title ?? '' }),
    confirmLabel: t('page.dialog.landing_confirm'),
    confirmIcon: 'star',
  });
  if (ok && (await editor.patchState({ landingPage: true }))) {
    notify('success', t('page.notify.landing', { label: page.value?.title ?? '' }));
  }
};
</script>

<template>
  <div class="flex flex-col gap-5">
    <div class="grid gap-5 md:grid-cols-[minmax(0,1fr)_240px]">
      <UiField :label="t('page.info.title', { locale: language })" :name="`${path}.title`" required>
        <UiInput
          v-model="translation.title"
          :maxlength="PAGE_LIMITS.title"
          :counter="true"
          :disabled="readonly"
          :lang="locale"
        />
      </UiField>
      <UiField :label="t('page.info.category')" name="category" :help="t('page.info.category_help')">
        <UiSelect v-model="form.category" :options="categories" :disabled="readonly" />
      </UiField>
    </div>

    <UiField
      :label="t('page.info.slug', { locale: language })"
      :name="`${path}.slug`"
      :help="page?.status === 'publish' ? t('page.info.slug_help_online') : t('page.info.slug_help')"
      required
    >
      <div class="flex items-stretch">
        <span
          class="inline-flex items-center rounded-l-md border border-r-0 border-line-strong bg-surface px-2.5 text-sm text-fg-muted"
          >{{ publicPrefix }}</span
        >
        <UiInput
          v-model="translation.slug"
          :maxlength="PAGE_LIMITS.slug"
          :disabled="readonly || auto[locale]"
          class="rounded-l-none"
        />
      </div>
      <template #below>
        <p v-if="slugState === 'checking'" class="m-0 flex items-center gap-1.5 text-sm text-fg-muted" role="status">
          <UiIcon name="clock" class="size-4" />{{ t('page.info.slug_checking') }}
        </p>
        <p v-else-if="slugState === 'free'" class="m-0 flex items-center gap-1.5 text-sm text-success" role="status">
          <UiIcon name="check-circle" class="size-4" />{{ t('page.info.slug_free') }}
        </p>
        <p v-else-if="slugState === 'used'" class="m-0 flex items-center gap-1.5 text-sm text-danger" role="status">
          <UiIcon name="x-circle" class="size-4" />{{ t('page.info.slug_used', { title: slugOwner }) }}
        </p>
        <UiCheckbox
          v-if="!readonly"
          :model-value="auto[locale]"
          :label="t('page.info.slug_auto')"
          @update:model-value="setAuto"
        />
      </template>
    </UiField>

    <UiField :label="t('page.info.header_image')" name="headerImage" :help="t('page.info.header_image_help')">
      <div class="flex flex-wrap items-start gap-4">
        <div
          class="flex h-20 w-32 shrink-0 items-center justify-center overflow-hidden rounded-md border border-line bg-surface"
        >
          <img v-if="form.headerImage" :src="form.headerImage" alt="" class="size-full object-cover" />
          <UiIcon v-else name="image" class="size-6 text-fg-subtle" />
        </div>
        <div class="flex min-w-60 flex-1 flex-col gap-2">
          <UiInput
            v-model="form.headerImage"
            type="url"
            :disabled="readonly"
            :placeholder="t('page.info.header_image_placeholder')"
          />
          <div v-if="!readonly" class="flex flex-wrap gap-2">
            <UiButton v-if="pickable" size="sm" icon="image" @click="picking = true">
              {{ t('page.info.header_image_pick') }}
            </UiButton>
            <UiButton
              v-if="form.headerImage"
              size="sm"
              variant="danger-soft"
              icon="trash"
              @click="form.headerImage = null"
            >
              {{ t('page.info.header_image_remove') }}
            </UiButton>
          </div>
        </div>
      </div>
    </UiField>

    <UiSwitch
      v-if="page"
      :model-value="page.landingPage"
      :label="t('page.info.landing')"
      :description="landingHelp"
      :disabled="landingDisabled"
      @update:model-value="setLanding"
    />

    <MediaPickerDialog
      v-if="pickable && picking"
      v-model:open="picking"
      type="img"
      :locale="locale"
      @choose="onChoose"
    />
  </div>
</template>
