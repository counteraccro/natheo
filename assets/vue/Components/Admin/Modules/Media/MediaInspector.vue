<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Panneau d'un média : aperçu, format, adresse à copier, couverture d'une vidéo, titre et texte alternatif par langue,
 * contenus qui l'utilisent et actions selon ses droits
 */
import { computed, onBeforeUnmount, onMounted, ref, shallowRef, useTemplateRef } from 'vue';
import { useRouter } from 'vue-router';
import { UiAlert, UiButton, UiField, UiForm, UiIcon, UiInput, UiSkeleton, UiTabs, UiTextarea, notify } from '@ui';
import { notifyApiError } from '@/vue/Composables/Global/Api/notifyApiError';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useAdminResource } from '@/vue/Composables/Admin/useAdminResource';
import { useMediaScreen } from '@/vue/Composables/Admin/Media/mediaScreen';
import { MEDIA_COLLECTION } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import { changeConcerns, notifyResourceChange, onResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import { formatDateTime, formatSize, localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { formatDuration, mediaKey, pathLabel } from '@/vue/Composables/Admin/Media/mediaFormat';
import { videoFrame } from '@/vue/Composables/Admin/Media/videoFrame';
import { urlWithId } from '@/vue/Composables/Admin/urlWithId';
import type { AdminMedia, AdminMediaUsage } from '@/ts/Admin/Api/AdminMedia.type';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';

const props = defineProps<{ id: number }>();

const { t, api, bootstrap, can } = useAdminContext();
const router = useRouter();
const screen = useMediaScreen();
const { explorer, actions } = screen;
const LEAVE_KEY = 'media';
const resource = useAdminResource<AdminMedia>(MEDIA_COLLECTION, props.id, { leaveKey: LEAVE_KEY });
const { data, errors, loading, saving, conflict } = resource;
const usages = shallowRef<AdminMediaUsage[]>([]);
const locales = bootstrap.locales;
const tabs = locales.map((code) => ({ id: code, label: localeName(code, bootstrap.locale) }));
const defaultLocale = bootstrap.defaultLocale;
// Nom en minuscules au fil de la phrase (« le titre en français »)
const defaultLanguage =
  new Intl.DisplayNames([bootstrap.locale], { type: 'language' }).of(defaultLocale) ?? defaultLocale;
const language = ref(defaultLocale);
const coverBusy = ref(false);
const coverInput = useTemplateRef<HTMLInputElement>('coverInput');
const video = useTemplateRef<HTMLVideoElement>('video');
const key = mediaKey(props.id);
const locale = bootstrap.locale;

const media = computed(() => data.value);
const editable = computed(() => media.value !== null && media.value.permissions.edit && !media.value.trashed);
const dirty = computed(() => leaveGuard.isDirty(LEAVE_KEY));
const translationAt = (code: string) => media.value?.translations?.find((item) => item.locale === code);
// Les erreurs de l'API suivent l'ordre des traductions envoyées, pas celui des onglets
const translationIndex = (code: string): number =>
  media.value?.translations?.findIndex((item) => item.locale === code) ?? -1;
const prefixes = computed(() =>
  Object.fromEntries(locales.map((code) => [code, `translations[${translationIndex(code)}]`]))
);

const facts = computed(() => {
  const item = media.value;
  if (!item) return [];
  const list = [{ label: t('media.detail.format'), value: item.extension.toUpperCase() }];
  if (item.type !== 'file') {
    list.push({ label: t('media.detail.dimensions'), value: `${item.width ?? '…'} × ${item.height ?? '…'}` });
  }
  if (item.type === 'video')
    list.push({ label: t('media.detail.duration'), value: formatDuration(item.duration) || '…' });
  list.push({ label: t('media.detail.size'), value: formatSize(item.size, locale) });
  return list;
});

const USAGE_ICONS: Record<string, IconName> = { faq_text: 'info', carousel: 'image' };
const usageLink = (usage: AdminMediaUsage): string | null => {
  if (usage.type === 'faq_text') {
    return can.canOperation('admin_faq_get')
      ? router.resolve({ name: 'faq_edit', params: { id: usage.id } }).href
      : null;
  }
  if (usage.type === 'carousel') {
    return can.canOperation('admin_carousel_get')
      ? router.resolve({ name: 'carousel_edit', params: { id: usage.id } }).href
      : null;
  }
  return urlWithId(bootstrap.urls.pageEdit, usage.id);
};
const USAGE_LABELS: Record<string, string> = {
  page_header: t('media.detail.usage_page_header'),
  page_text: t('media.detail.usage_page_text'),
  page_draft: t('media.detail.usage_page_draft'),
  faq_text: t('media.detail.usage_faq_text'),
  carousel: t('media.detail.usage_carousel'),
};

const loadUsages = async (): Promise<void> => {
  usages.value = (
    await api.getCollection<AdminMediaUsage>('/admin/media_usages', { media: props.id, itemsPerPage: 100 })
  ).members;
};

const load = async (): Promise<void> => {
  await resource.load();
  if (data.value) actions.remember(data.value);
  await loadUsages().catch(() => (usages.value = []));
};

const save = async (): Promise<void> => {
  const item = media.value;
  if (!item?.translations) return;
  const saved = await resource.save({
    translations: item.translations.map(({ locale: code, title, alt }) => ({ locale: code, title, alt })),
  });
  if (saved) {
    notify('success', t('media.detail.saved'));
    actions.remember(saved);
    notifyResourceChange(MEDIA_COLLECTION, { ids: [props.id], source: resource });
  }
};

const copyUrl = async (): Promise<void> => {
  if (!media.value?.url) return;
  await navigator.clipboard?.writeText(new URL(media.value.url, window.location.origin).href);
  notify('success', t('media.detail.url_copied'));
};

const sendCover = async (cover: Blob | null): Promise<void> => {
  if (!cover) return;
  coverBusy.value = true;
  try {
    const form = new FormData();
    form.append('media', actions.mediaIri(props.id));
    form.append('cover', cover, cover instanceof File ? cover.name : 'cover.webp');
    await api.upload(`/admin/media_posters`, form);
    notify('success', t('media.detail.cover_replaced'));
    await resource.load();
    notifyResourceChange(MEDIA_COLLECTION, { ids: [props.id], source: resource });
  } catch (caught) {
    notifyApiError(caught);
  } finally {
    coverBusy.value = false;
  }
};
const coverFromFrame = async (): Promise<void> => {
  if (video.value) await sendCover(await videoFrame(video.value));
};
const coverFromFile = (event: Event): void => {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0] ?? null;
  input.value = '';
  void sendCover(file);
};

// Une action sur ce média le relit (conflit si modifié), sa suppression ferme le panneau
const stop = onResourceChange(MEDIA_COLLECTION, (change) => {
  if (change.source === resource || !changeConcerns(change, props.id)) return;
  if (change.deleted) {
    leaveGuard.untrack(LEAVE_KEY);
    void explorer.openMedia(null);
  } else if (dirty.value) {
    conflict.value = true;
  } else {
    void load();
  }
});
onBeforeUnmount(stop);
onMounted(() => void load());

const SECTION = 'grid gap-3 border-b border-line px-5 py-[18px] last:border-b-0';
</script>

<template>
  <aside
    class="flex min-h-0 flex-col border-l border-line bg-bg max-[1100px]:fixed max-[1100px]:inset-y-0 max-[1100px]:right-0 max-[1100px]:z-40 max-[1100px]:w-[min(400px,100vw)] max-[1100px]:shadow-dialog"
    :aria-labelledby="`media-detail-${id}`"
  >
    <div class="flex items-start gap-2.5 pt-4 pr-3 pb-3 pl-5">
      <h2 :id="`media-detail-${id}`" class="m-0 flex-1 text-[15px] leading-snug font-[650] [overflow-wrap:anywhere]">
        {{ media?.title ?? t('media.detail.loading') }}
        <small v-if="media" class="mt-[3px] block text-[12.5px] font-medium text-fg-subtle">{{ media.name }}</small>
      </h2>
      <UiButton
        size="sm"
        variant="ghost"
        icon="close"
        :aria-label="t('media.detail.close')"
        @click="explorer.openMedia(null)"
      />
    </div>

    <div v-if="loading && !media" class="px-5"><UiSkeleton :lines="8" /></div>
    <template v-else-if="media">
      <div class="min-h-0 flex-1 overflow-auto">
        <div v-if="media.type === 'video'" class="mx-5 grid overflow-hidden rounded-[10px] bg-code">
          <video
            v-if="media.url"
            ref="video"
            :src="media.url"
            :poster="media.thumbnailUrl ?? undefined"
            controls
            preload="metadata"
            crossorigin="anonymous"
            class="block max-h-[300px] w-full bg-code"
            :aria-label="media.title"
          />
          <span v-else class="grid h-40 place-items-center text-on-code-muted"
            ><UiIcon name="video" class="size-8"
          /></span>
        </div>
        <div
          v-else
          class="mx-5 grid max-h-[300px] min-h-40 place-items-center rounded-[10px] bg-surface p-3.5"
          :class="
            media.type === 'img' &&
            'bg-[conic-gradient(var(--line)_25%,transparent_0_50%,var(--line)_0_75%,transparent_0)] bg-size-[16px_16px]'
          "
        >
          <img
            v-if="media.type === 'img' && (media.url ?? media.thumbnailUrl)"
            :src="(media.url ?? media.thumbnailUrl)!"
            :alt="media.alt ?? ''"
            class="block max-h-[272px] max-w-full rounded-[3px] object-contain shadow-[0_1px_3px_rgb(17_17_20/0.15)]"
          />
          <span
            v-else
            class="grid h-40 w-[120px] place-items-end-start rounded-[3px] bg-bg p-3 text-[30px] leading-none font-[750] text-fg uppercase shadow-[0_6px_14px_-6px_rgb(17_17_20/0.18)]"
          >
            {{ media.extension }}
          </span>
        </div>

        <dl class="mx-5 mt-3 mb-0 grid auto-cols-fr grid-flow-col">
          <div
            v-for="fact in facts"
            :key="fact.label"
            class="flex flex-col-reverse gap-px border-l border-line px-3 py-0.5 first:border-l-0 first:pl-0"
          >
            <dt class="text-xs text-fg-subtle">{{ fact.label }}</dt>
            <dd class="m-0 text-sm font-[650] whitespace-nowrap tabular-nums">{{ fact.value }}</dd>
          </div>
        </dl>

        <div v-if="conflict" class="px-5 pt-4">
          <UiAlert variant="danger" :title="t('media.detail.conflict_title')">
            {{ t('media.detail.conflict_text') }}
            <template #action>
              <UiButton size="sm" icon="refresh" @click="load()">{{ t('media.detail.reload') }}</UiButton>
            </template>
          </UiAlert>
        </div>

        <div :class="SECTION">
          <p
            v-if="media.trashed"
            class="m-0 flex items-start gap-2 rounded-lg bg-warning-soft px-3 py-2.5 text-[13px] text-warning"
          >
            <UiIcon name="trash" class="mt-px size-4" />
            {{ t('media.detail.trashed', { date: formatDateTime(media.trashedAt, locale) }) }}
          </p>
          <div v-else class="flex gap-1.5">
            <input
              :value="media.url ?? ''"
              readonly
              class="h-8 min-w-0 flex-1 rounded-md border border-line bg-surface px-2.5 font-mono text-xs text-fg-muted"
              :aria-label="t('media.detail.url')"
            />
            <UiButton size="sm" icon="copy" @click="copyUrl">{{ t('media.detail.copy_url') }}</UiButton>
          </div>
        </div>

        <div v-if="media.type === 'video'" :class="SECTION">
          <h3 class="m-0 text-sm font-[650]">{{ t('media.detail.cover') }}</h3>
          <div class="grid grid-cols-[112px_1fr] items-start gap-3">
            <img
              v-if="media.thumbnailUrl"
              :src="media.thumbnailUrl"
              alt=""
              class="aspect-video w-28 rounded-md object-cover"
            />
            <span v-else class="grid aspect-video w-28 place-items-center rounded-md bg-code text-on-code-muted">
              <UiIcon name="video" class="size-6" />
            </span>
            <div>
              <p class="m-0 text-[13px] text-fg-subtle">{{ t('media.detail.cover_help') }}</p>
              <div v-if="editable" class="mt-2 flex flex-wrap gap-1.5">
                <UiButton size="sm" icon="image" :disabled="coverBusy || !media.url" @click="coverFromFrame">
                  {{ t('media.detail.cover_frame') }}
                </UiButton>
                <UiButton size="sm" icon="upload" :disabled="coverBusy" @click="coverInput?.click()">
                  {{ t('media.detail.cover_file') }}
                </UiButton>
                <input
                  ref="coverInput"
                  type="file"
                  hidden
                  accept="image/jpeg,image/png,image/webp"
                  @change="coverFromFile"
                />
              </div>
            </div>
          </div>
        </div>

        <UiForm
          tag="div"
          :errors="errors"
          :id-prefix="`media-${id}`"
          :class="SECTION"
          :aria-label="t('media.detail.texts')"
        >
          <div class="flex items-center gap-2">
            <h3 class="m-0 flex-1 text-sm font-[650]">{{ t('media.detail.texts') }}</h3>
          </div>
          <p
            v-if="!media.permissions.edit && !media.trashed"
            class="m-0 flex items-start gap-2 rounded-lg bg-surface px-3 py-2.5 text-[13px] text-fg-muted"
          >
            <UiIcon name="lock" class="mt-px size-4" />
            {{ t('media.detail.read_only', { login: media.author?.login ?? t('media.detail.author_deleted_inline') }) }}
          </p>
          <UiTabs v-model="language" :tabs="tabs" :label="t('media.detail.languages')" :error-prefixes="prefixes">
            <template v-for="tab in tabs" :key="tab.id" #[tab.id]>
              <div v-if="translationAt(tab.id)" class="grid gap-3 pt-3">
                <UiField
                  :label="t('media.detail.title')"
                  :name="`${prefixes[tab.id]}.title`"
                  :required="tab.id === defaultLocale"
                  :help="
                    tab.id === defaultLocale ? undefined : t('media.detail.title_help', { language: defaultLanguage })
                  "
                >
                  <UiInput v-model="translationAt(tab.id)!.title" :maxlength="255" :disabled="!editable" />
                </UiField>
                <UiField
                  v-if="media.type === 'img'"
                  :label="t('media.detail.alt')"
                  :name="`${prefixes[tab.id]}.alt`"
                  :help="t('media.detail.alt_help')"
                >
                  <UiTextarea v-model="translationAt(tab.id)!.alt" :rows="2" :maxlength="255" :disabled="!editable" />
                </UiField>
              </div>
            </template>
          </UiTabs>
        </UiForm>

        <div :class="SECTION">
          <div class="flex items-center gap-2">
            <h3 class="m-0 flex-1 text-sm font-[650]">{{ t('media.detail.usages') }}</h3>
            <span
              class="h-[22px] min-w-[22px] rounded-full bg-surface px-[7px] text-center text-xs leading-[22px] font-[650] text-fg-muted"
            >
              {{ usages.length }}
            </span>
          </div>
          <ul v-if="usages.length" class="-mx-2 m-0 grid list-none gap-0.5 p-0">
            <li v-for="usage in usages" :key="`${usage.type}-${usage.id}`">
              <component
                :is="usageLink(usage) ? 'a' : 'span'"
                :href="usageLink(usage) ?? undefined"
                class="grid grid-cols-[auto_1fr_auto] items-center gap-2.5 rounded-lg p-[7px_8px] text-[13.5px] font-[550] text-fg no-underline"
                :class="usageLink(usage) && 'ui-ring hover:bg-surface'"
              >
                <UiIcon :name="USAGE_ICONS[usage.type] ?? 'file'" class="size-4 text-fg-subtle" />
                <span>
                  {{ usage.title ?? '—' }}
                  <small class="block text-xs font-medium text-fg-subtle">{{ USAGE_LABELS[usage.type] }}</small>
                </span>
                <UiIcon v-if="usageLink(usage)" name="external" class="size-4 text-fg-subtle" />
              </component>
            </li>
          </ul>
          <p v-else class="m-0 text-[13px] text-fg-subtle">{{ t('media.detail.no_usage') }}</p>
        </div>

        <div :class="SECTION">
          <dl class="m-0 grid grid-cols-[auto_1fr] gap-x-3.5 gap-y-[7px] text-[13px]">
            <dt class="text-fg-subtle">{{ t('media.detail.folder') }}</dt>
            <dd class="m-0 text-right [overflow-wrap:anywhere]">
              <button
                v-if="!media.trashed && media.folderPath.length"
                type="button"
                class="ui-ring rounded-sm font-semibold text-primary hover:underline"
                @click="explorer.openFolder(media.folderPath[media.folderPath.length - 1].id)"
              >
                {{ pathLabel(media.folderPath, t('media.explorer.root')) }}
              </button>
              <template v-else>{{ pathLabel(media.folderPath, t('media.explorer.root')) }}</template>
            </dd>
            <dt class="text-fg-subtle">{{ t('media.detail.author') }}</dt>
            <dd class="m-0 text-right">{{ media.author?.login ?? t('media.detail.author_deleted') }}</dd>
            <dt class="text-fg-subtle">{{ t('media.detail.created_at') }}</dt>
            <dd class="m-0 text-right">{{ formatDateTime(media.createdAt, locale) }}</dd>
          </dl>
        </div>
      </div>

      <div class="flex items-center gap-1 border-t border-line py-3 pr-4 pl-3">
        <template v-if="media.trashed">
          <UiButton size="sm" icon="undo" :disabled="!media.permissions.edit" @click="actions.restore([key])">
            {{ t('media.detail.restore') }}
          </UiButton>
          <span class="flex-1" />
          <UiButton
            size="sm"
            variant="danger-soft"
            icon="trash"
            :disabled="!media.permissions.delete"
            @click="actions.remove([key])"
          >
            {{ t('media.detail.delete') }}
          </UiButton>
        </template>
        <template v-else>
          <UiButton
            size="sm"
            variant="ghost"
            icon="download"
            :href="media.url ?? undefined"
            :download="media.name"
            :aria-label="t('media.detail.download')"
            :title="t('media.detail.download')"
          />
          <template v-if="editable">
            <UiButton
              size="sm"
              variant="ghost"
              icon="folder-move"
              :aria-label="t('media.detail.move')"
              :title="t('media.detail.move')"
              @click="screen.moveTo([key])"
            />
            <UiButton
              size="sm"
              variant="ghost"
              icon="trash"
              :aria-label="t('media.detail.trash')"
              :title="t('media.detail.trash')"
              @click="actions.trash([key])"
            />
            <span class="flex-1" />
            <UiButton size="sm" variant="primary" icon="check" :loading="saving" :disabled="!dirty" @click="save">
              {{ t('media.detail.save') }}
            </UiButton>
          </template>
        </template>
      </div>
    </template>
  </aside>
</template>
