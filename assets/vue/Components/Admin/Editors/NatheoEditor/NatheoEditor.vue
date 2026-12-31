<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Natheo-Editor : crée l'éditeur avec les modules du préréglage et l'affiche avec le rendu du thème courant, ou
 * celui du site
 */
import { defineAsyncComponent, inject } from 'vue';
import { routerKey } from 'vue-router';
import { ADMIN_CONTEXT } from '@/vue/Composables/Admin/useAdminContext';
import { SITE_EDITOR } from '@/vue/Composables/Admin/Editor/NatheoEditor/siteEditor';
import { useSiteRender } from '@/vue/Composables/Admin/Editor/NatheoEditor/siteRender';
import {
  moduleDomains,
  modulesForPreset,
  natheoEditorModules,
} from '@/vue/Composables/Admin/Editor/NatheoEditor/natheoEditorModules';
import { useNatheoEditorView } from '@/vue/Composables/Admin/Editor/NatheoEditor/useNatheoEditorView';
import { createPageTitles, PAGE_READ_OPERATION } from '@/vue/Composables/Admin/Page/pageSearch';
import { natheoEditorRender } from '@/vue/Composables/Admin/Editor/NatheoEditor/natheoEditorRenders';
import type { AdminEditorProps } from '@/ts/Admin/Editor/AdminEditor.type';
import type { NatheoEditorTranslate } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';

const props = defineProps<AdminEditorProps>();
const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

const context = inject(ADMIN_CONTEXT, null);
const site = inject(SITE_EDITOR, null);
const t: NatheoEditorTranslate = (key, params) => context?.translator.t(key, params) ?? key;
// Préréglage et modules visibles lus à la création
const modules = modulesForPreset(
  natheoEditorModules(),
  props.preset,
  (module) => context?.menu.isModuleVisible(module) ?? true
);
// Libellés affichés par leur clé tant que le domaine n'est pas chargé
for (const domain of moduleDomains(modules)) {
  context?.translator.loadDomain(domain).catch(() => undefined);
}
// Titres des pages des liens P#id, lus seulement quand le module Pages est accessible
const pages =
  context && context.menu.isModuleVisible('page') && context.can.canOperation(PAGE_READ_OPERATION)
    ? createPageTitles(context.api)
    : null;
const view = useNatheoEditorView(
  props,
  (value) => emit('update:modelValue', value),
  modules,
  t,
  {
    theme: context?.bootstrap.site.theme ?? null,
    render: useSiteRender(inject(routerKey, null)),
    text: site ? { class: site.textClass, 'data-front-theme': site.theme } : undefined,
  },
  pages,
  context ? (operation) => context.can.canOperation(operation) : undefined
);
const Render = site?.render ?? defineAsyncComponent(natheoEditorRender(props.theme));
</script>

<template>
  <Render :view="view" />
  <component
    :is="view.dialog.value.component"
    v-if="view.dialog.value"
    :editor="view.editor.value"
    :command="view.dialog.value.command"
    :t="t"
    :lang="props.lang"
    @close="view.closeDialog()"
  />
</template>
