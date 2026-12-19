<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Aperçu du menu au rendu du thème du site, dans une iframe réduite à la largeur du cadre : arbre enregistré, position
 * et type du formulaire, mise en page choisie dans la ligne ouverte ; langue, largeur et mode sombre
 */
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { adminMenuToApiMenu } from '@/vue/Composables/Admin/Menu/menuPreview';
import { MENU_ELEMENT_LAYOUTS, menuTypeLabel } from '@/vue/Composables/Admin/Menu/menuLayouts';
import { postPreviewMessage, readPreviewMessage } from '@/vue/Composables/Global/previewMessage';
import type { MenuTree } from '@/vue/Composables/Admin/Menu/useMenuTree';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminMenu } from '@/ts/Admin/Api/AdminMenu.type';
import type { MenuPosition, MenuType } from '@/ts/Front/Api/Menu.type';

/** Largeur rendue par le thème : grand écran (menus de l'en-tête affichés) ou téléphone */
const WIDTHS = { desktop: 1280, mobile: 390 } as const;
/** Hauteur du cadre avant la première mesure envoyée par l'aperçu */
const MIN_HEIGHT = 160;

const props = defineProps<{ data: Partial<AdminMenu>; screen: FormScreenState<AdminMenu>; tree: MenuTree }>();

const { t, bootstrap } = useAdminContext();
const locale = ref(props.screen.currentLocale);
const device = ref<keyof typeof WIDTHS>('desktop');
const dark = ref(false);
const height = ref(MIN_HEIGHT);
const ready = ref(false);
const frame = ref<HTMLIFrameElement | null>(null);
const stage = ref<HTMLElement | null>(null);
/** Place disponible pour le site, bordures du cadre déduites */
const stageWidth = ref(0);
const src = computed(() => `${bootstrap.basePath}menu/preview/${locale.value}`);
const { line, lineLayout } = props.tree;

// Position et type lus ou enregistrés, pour signaler ceux du formulaire qui ne le sont pas encore
const saved = ref({ position: props.data.position, type: props.data.type });
watch(
  () => props.screen.resource.etag.value,
  () => (saved.value = { position: props.data.position, type: props.data.type })
);
const unsavedType = computed(() =>
  props.data.type !== saved.value.type || props.data.position !== saved.value.position
    ? t(menuTypeLabel(props.data.type ?? ''))
    : null
);

/** Mise en page de la ligne ouverte, quand elle diffère de celle enregistrée */
const lineChoice = computed(() => {
  const current = line.value;
  if (!lineLayout.value || !current || current.id === null) return null;
  const layout = current.resource.data.value?.layout ?? null;
  const element = props.tree.find(current.id)?.element;
  return element && element.layout !== layout ? { id: current.id, layout, label: element.label } : null;
});

const menu = computed(() =>
  adminMenuToApiMenu(
    {
      id: props.data.id ?? 0,
      position: (props.data.position ?? 'header') as MenuPosition,
      type: (props.data.type ?? 'header_menu_deroulant') as MenuType,
      elements: props.tree.elements.value,
      line: lineChoice.value,
    },
    locale.value
  )
);

// Grand écran : au moins la largeur où le thème affiche les menus de l'en-tête, toute celle du cadre au-delà
/** Épaisseur totale des bordures du cadre : fine sur grand écran, contour du téléphone sinon */
const border = computed(() => (device.value === 'mobile' ? 12 : 2));
const width = computed(() =>
  device.value === 'desktop' ? Math.max(WIDTHS.desktop, Math.floor(stageWidth.value)) : WIDTHS.mobile
);
const scale = computed(() => (stageWidth.value > 0 ? Math.min(1, stageWidth.value / width.value) : 1));
const languages = props.screen.locales.map((code) => ({ code, label: localeName(code, bootstrap.locale) }));
const themeLabel = bootstrap.site.theme?.label ?? '';

const send = (): void => {
  if (!ready.value) return;
  // Copie simple : un objet réactif ne passe pas par postMessage
  postPreviewMessage(frame.value?.contentWindow, { type: 'data', data: JSON.parse(JSON.stringify(menu.value)) });
  postPreviewMessage(frame.value?.contentWindow, { type: 'scheme', dark: dark.value });
};

const onMessage = (event: MessageEvent): void => {
  const message = readPreviewMessage(event, frame.value?.contentWindow);
  if (message?.type === 'ready') {
    ready.value = true;
    send();
  } else if (message?.type === 'height') {
    height.value = Math.max(MIN_HEIGHT, message.height);
  } else if (message?.type === 'scheme') {
    dark.value = message.dark;
  }
};

watch([menu, dark], send, { deep: true });
// Nouvelle langue : l'iframe se recharge et redemande le menu
watch(locale, () => {
  ready.value = false;
  height.value = MIN_HEIGHT;
});

const available = ref(0);
watch([available, border], () => (stageWidth.value = Math.max(0, available.value - border.value)));
const resize = new ResizeObserver(([entry]) => (available.value = entry.contentRect.width));
onMounted(() => {
  window.addEventListener('message', onMessage);
  if (stage.value?.parentElement) resize.observe(stage.value.parentElement);
});
onBeforeUnmount(() => {
  window.removeEventListener('message', onMessage);
  resize.disconnect();
});

const SEGMENT = 'flex rounded-lg bg-surface p-0.5';
const SEGMENT_BUTTON =
  'ui-ring inline-flex h-7 min-w-8 cursor-pointer items-center justify-center gap-1.5 rounded-md px-2.5 text-xs font-semibold text-fg-muted aria-pressed:bg-bg aria-pressed:text-fg aria-pressed:shadow-[0_0_0_1px_var(--line)]';
const elementLayoutLabel = (layout: string): string =>
  t(MENU_ELEMENT_LAYOUTS.find((choice) => choice.value === layout)?.label ?? layout);
</script>

<template>
  <div class="grid gap-2.5">
    <div class="flex flex-wrap items-center gap-2">
      <div :class="SEGMENT" role="group" :aria-label="t('menu.preview.languages')">
        <button
          v-for="language in languages"
          :key="language.code"
          type="button"
          :class="SEGMENT_BUTTON"
          :aria-pressed="locale === language.code"
          :title="language.label"
          @click="locale = language.code"
        >
          {{ language.code.toUpperCase() }}
        </button>
      </div>
      <div :class="SEGMENT" role="group" :aria-label="t('menu.preview.width')">
        <button
          type="button"
          :class="SEGMENT_BUTTON"
          :aria-pressed="device === 'desktop'"
          :aria-label="t('menu.preview.desktop')"
          @click="device = 'desktop'"
        >
          <UiIcon name="desktop" class="size-4" />
        </button>
        <button
          type="button"
          :class="SEGMENT_BUTTON"
          :aria-pressed="device === 'mobile'"
          :aria-label="t('menu.preview.mobile')"
          @click="device = 'mobile'"
        >
          <UiIcon name="mobile" class="size-4" />
        </button>
      </div>
      <button
        type="button"
        class="ui-ring ml-auto inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-fg-muted hover:bg-surface-hover hover:text-fg"
        :aria-pressed="dark"
        :aria-label="t('menu.preview.dark')"
        @click="dark = !dark"
      >
        <UiIcon :name="dark ? 'moon' : 'sun'" class="size-4" />
      </button>
    </div>

    <p v-if="unsavedType" class="m-0 flex items-center gap-1.5 text-xs font-semibold text-warning">
      <UiIcon name="info" class="size-4 shrink-0" />{{ t('menu.preview.unsaved_type', { label: unsavedType }) }}
    </p>
    <p v-if="lineChoice" class="m-0 flex items-center gap-1.5 text-xs font-semibold text-warning">
      <UiIcon name="info" class="size-4 shrink-0" />{{
        t('menu.preview.unsaved_line', {
          label: lineChoice.label,
          layout: lineChoice.layout === null ? t('menu.preview.layout_menu') : elementLayoutLabel(lineChoice.layout),
        })
      }}
    </p>

    <div
      ref="stage"
      class="relative mx-auto max-w-full overflow-hidden border-line-strong bg-surface"
      :class="device === 'mobile' ? 'rounded-[22px] border-[6px] border-fg' : 'w-full rounded-[10px] border'"
      :style="{
        height: `${Math.ceil(height * scale) + border}px`,
        width: device === 'mobile' ? `${Math.ceil(width * scale) + border}px` : undefined,
      }"
    >
      <iframe
        :key="src"
        ref="frame"
        :src="src"
        :title="t('menu.preview.frame')"
        class="absolute top-0 left-0 block origin-top-left border-0"
        :style="{ width: `${width}px`, height: `${height}px`, transform: `scale(${scale})` }"
      ></iframe>
    </div>
    <p class="m-0 text-xs text-fg-subtle">{{ t('menu.preview.foot', { theme: themeLabel }) }}</p>
  </div>
</template>
