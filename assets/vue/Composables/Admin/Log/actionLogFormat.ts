/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Libellés du journal des actions : actions, modules et champs modifiés
 */
import { computed, watchEffect, type ComputedRef } from 'vue';
import { useRouter, type Router } from 'vue-router';
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { BadgeTone } from '@/ts/Admin/Ui/Display/UiBadge.type';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type { AdminModule } from '@/ts/Admin/Api/AdminModule.type';

/** Clé de traduction et couleur des actions communes ; une action propre à un module garde son nom */
export const ACTION_LOG_ACTIONS: Record<string, { label: string; tone: BadgeTone }> = {
  create: { label: t('log.action.create'), tone: 'success' },
  update: { label: t('log.action.update'), tone: 'primary' },
  delete: { label: t('log.action.delete'), tone: 'danger' },
  enable: { label: t('log.action.enable'), tone: 'success' },
  disable: { label: t('log.action.disable'), tone: 'warning' },
};

/**
 * Nom d'une action
 * @param action
 * @param translate
 */
export function actionLabel(action: string, translate: Translator['t']): string {
  const known = ACTION_LOG_ACTIONS[action];
  return known ? translate(known.label) : action;
}

/**
 * Couleur d'une action
 * @param action
 */
export function actionTone(action: string): BadgeTone {
  return ACTION_LOG_ACTIONS[action]?.tone ?? 'neutral';
}

/**
 * Nom d'un module visible, son identifiant sinon (module désactivé ou supprimé)
 * @param modules modules lus par le menu
 * @param id
 */
export function moduleLabel(modules: AdminModule[], id: string): string {
  return modules.find((module) => module.id === id)?.label ?? id;
}

export interface ChangeLabels {
  /** Clé de traduction du libellé de chaque champ des formulaires du module, par nom (translations.<champ>) */
  fields: Map<string, string>;
  /** Domaines de traduction de ces libellés */
  domains: string[];
}

/**
 * Libellés des champs des formulaires d'un module, lus dans ses routes
 * @param router
 * @param module
 */
export function changeLabelsOf(router: Router, module: string): ChangeLabels {
  const fields = new Map<string, string>();
  const domains = new Set<string>();
  router
    .getRoutes()
    .filter((route) => route.meta.module === module && route.meta.form !== undefined)
    .forEach((route) => {
      (route.meta.domains ?? []).forEach((domain) => domains.add(domain));
      route.meta.form!.sections.forEach((section) =>
        section.fields.forEach((field) => {
          const name = field.type === 'translations' ? `${field.name}.${field.field}` : field.name;
          if (field.label && !fields.has(name)) fields.set(name, field.label);
        })
      );
    });
  return { fields, domains: [...domains] };
}

/**
 * Libellé d'un champ modifié : celui du formulaire, la langue ajoutée pour une traduction
 * (translations.en.label), le chemin lui-même sinon
 * @param path
 * @param labels
 * @param translate
 * @param locale langue de l'interface
 */
export function changeLabel(path: string, labels: ChangeLabels, translate: Translator['t'], locale: string): string {
  const translation = /^translations\.([a-z]{2}(?:[-_][A-Za-z]{2})?)\.(.+)$/.exec(path);
  const key = labels.fields.get(translation ? `translations.${translation[2]}` : path);
  if (key === undefined) return path;
  return translation ? `${translate(key)} (${localeName(translation[1], locale)})` : translate(key);
}

/**
 * Libellés des champs du module d'une action, ses domaines de traduction chargés à la demande
 * @param module module de l'action
 */
export function useChangeLabels(module: () => string): ComputedRef<ChangeLabels> {
  const router = useRouter();
  const { translator } = useAdminContext();
  const labels = computed(() => changeLabelsOf(router, module()));
  watchEffect(() => labels.value.domains.forEach((domain) => void translator.loadDomain(domain)));
  return labels;
}
