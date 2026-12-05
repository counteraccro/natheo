<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Erreurs de l'éditeur de page dans le récapitulatif : libellé de chaque champ, même d'une langue ou d'un onglet non
 * affiché, et ouverture de l'onglet, de la langue et du bloc du champ visé
 */
import { nextTick, onBeforeUnmount, watch } from 'vue';
import { useFormContext } from '@/vue/Composables/Admin/Ui/formContext';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { usePageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';

const { t, bootstrap } = useAdminContext();
const { editor, locale, tab, slot } = usePageEditor();
const form = useFormContext();

/** Onglet, langue et emplacement d'un chemin d'erreur de l'API */
interface Target {
  tab: string;
  locale?: string;
  slot?: number;
  label: string;
}

/** Libellé court d'un champ traduit */
const fieldLabel = (field: string): string =>
  ({
    title: t('page.info.title_short'),
    slug: t('page.info.slug_short'),
    description: t('page.seo.description_short'),
    keywords: t('page.seo.keywords'),
    author: t('page.seo.author'),
    copyright: t('page.seo.copyright'),
  })[field] ?? field;

const targetOf = (path: string): Target | null => {
  const translation = /^translations\[(\d+)\](?:\.metas)?(?:\.(\w+))?/.exec(path);
  if (translation) {
    const code = bootstrap.locales[Number(translation[1])];
    const field = translation[2] ?? 'title';
    const name = fieldLabel(field);
    return {
      tab: path.includes('.metas') ? 'seo' : 'info',
      locale: code,
      label: code ? `${name} (${localeName(code, bootstrap.locale)})` : name,
    };
  }
  const block = /^blocks\[(\d+)\](?:\.content\.translations\[(\d+)\])?/.exec(path);
  if (block) {
    const item = editor.form.value?.blocks[Number(block[1])];
    const code = block[2] === undefined ? undefined : bootstrap.locales[Number(block[2])];
    return {
      tab: 'content',
      slot: item?.slot,
      locale: code,
      label: t('page.errors.block', { slot: item?.slot ?? '' }),
    };
  }
  if (path === 'render') return { tab: 'content', label: t('page.content.layout') };
  if (path.startsWith('tags')) return { tab: 'tags', label: t('page.tabs.tags') };
  if (path.startsWith('menus')) return { tab: 'menus', label: t('page.tabs.menus') };
  if (path.startsWith('comments')) return { tab: 'comments', label: t('page.tabs.comments') };
  if (path === 'category') return { tab: 'info', label: t('page.info.category') };
  if (path === 'headerImage') return { tab: 'info', label: t('page.info.header_image') };
  return null;
};

// Libellés repris après chaque réponse et chaque changement d'onglet ou de langue, qui démonte des champs
const registerLabels = async (): Promise<void> => {
  await nextTick();
  Object.keys(form?.errors.all.value ?? {}).forEach((path) => {
    const target = targetOf(path);
    if (target && form && form.labelOf(path) === undefined) form.register(path, target.label);
  });
};
watch(() => [form?.errors.version.value, locale.value, tab.value], registerLabels, { flush: 'post' });

const removeRevealer = form?.addRevealer((path) => {
  const target = targetOf(path);
  if (target === null) return false;
  let changed = false;
  if (target.locale && target.locale !== locale.value) {
    locale.value = target.locale;
    changed = true;
  }
  if (target.slot !== undefined && target.slot !== slot.value) {
    slot.value = target.slot;
    changed = true;
  }
  if (target.tab !== tab.value) {
    tab.value = target.tab;
    changed = true;
  }
  return changed;
});
onBeforeUnmount(() => removeRevealer?.());
</script>

<template>
  <span hidden></span>
</template>
