<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Aperçu d'un élément en cours d'édition au rendu du thème actif du site, dans une iframe par langue
 */
import { computed, ref } from 'vue';
import { UiSwitch, UiTabs } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { useSitePreview } from '@/vue/Composables/Admin/Screen/useSitePreview';

/** Hauteur du cadre avant la première mesure envoyée par l'aperçu */
const MIN_HEIGHT = 64;

const props = defineProps<{
  /** Chemin de l'aperçu dans le back-office, sans la langue */
  path: string;
  /** Données de l'aperçu dans une langue, au format de l'API du site */
  data: (locale: string) => unknown;
  locales: string[];
  /** Langue affichée à l'ouverture */
  initialLocale: string;
  title: string;
  help: string;
  darkLabel: string;
}>();

const { bootstrap } = useAdminContext();
const locale = ref(props.initialLocale);
// Par langue : en changeant d'onglet, le cadre retiré ne doit pas effacer celui qui vient d'apparaître
const frames = new Map<string, HTMLIFrameElement>();
const frame = (): HTMLIFrameElement | undefined => frames.get(locale.value);
const tabs = props.locales.map((code) => ({ id: code, label: localeName(code, bootstrap.locale) }));
const src = computed(() => `${bootstrap.basePath}${props.path}/${locale.value}`);

const setFrame = (code: string, element: unknown): void => {
  if (element instanceof HTMLIFrameElement) frames.set(code, element);
  else frames.delete(code);
};

const { dark, height } = useSitePreview({
  frame,
  data: () => props.data(locale.value),
  locale,
  minHeight: MIN_HEIGHT,
});
</script>

<template>
  <div class="flex flex-col gap-2">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <p class="m-0 font-semibold text-fg">{{ title }}</p>
        <p class="m-0 text-sm text-fg-subtle">{{ help }}</p>
      </div>
      <div class="w-40">
        <UiSwitch v-model="dark" :label="darkLabel" />
      </div>
    </div>
    <UiTabs v-model="locale" :tabs="tabs" :label="title">
      <template v-for="tab in tabs" :key="tab.id" #[tab.id]>
        <iframe
          v-if="tab.id === locale"
          :ref="(element) => setFrame(tab.id, element)"
          :src="src"
          :title="title"
          class="block w-full rounded-md border border-line"
          :style="{ height: height + 'px' }"
        ></iframe>
      </template>
    </UiTabs>
  </div>
</template>
