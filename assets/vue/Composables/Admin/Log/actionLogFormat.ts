/**
 * @author Gourdon Aymeric
 * @version 1.1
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

/** Clé de traduction et couleur de chaque action connue ; une action inconnue garde son nom */
export const ACTION_LOG_ACTIONS: Record<string, { label: string; tone: BadgeTone }> = {
  create: { label: t('log.action.create'), tone: 'success' },
  update: { label: t('log.action.update'), tone: 'primary' },
  delete: { label: t('log.action.delete'), tone: 'danger' },
  enable: { label: t('log.action.enable'), tone: 'success' },
  disable: { label: t('log.action.disable'), tone: 'warning' },
  archive: { label: t('log.action.archive'), tone: 'warning' },
  publish: { label: t('log.action.publish'), tone: 'success' },
  submit: { label: t('log.action.submit'), tone: 'primary' },
  withdraw: { label: t('log.action.withdraw'), tone: 'neutral' },
  approve: { label: t('log.action.approve'), tone: 'success' },
  refuse: { label: t('log.action.refuse'), tone: 'danger' },
  regenerate: { label: t('log.action.regenerate'), tone: 'warning' },
  anonymize: { label: t('log.action.anonymize'), tone: 'danger' },
  reset_password: { label: t('log.action.reset_password'), tone: 'warning' },
  move: { label: t('log.action.move'), tone: 'neutral' },
  trash: { label: t('log.action.trash'), tone: 'danger' },
  restore: { label: t('log.action.restore'), tone: 'success' },
  validate: { label: t('log.action.validate'), tone: 'success' },
  moderate: { label: t('log.action.moderate'), tone: 'warning' },
  wait_validation: { label: t('log.action.wait_validation'), tone: 'neutral' },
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
 * Libellés des champs d'un module : ceux de ses formulaires, puis ceux déclarés pour ses écrans propres
 * @param router
 * @param module
 */
export function changeLabelsOf(router: Router, module: string): ChangeLabels {
  const fields = new Map<string, string>();
  const domains = new Set<string>();
  const routes = router.getRoutes().filter((route) => route.meta.module === module);
  routes.forEach((route) => {
    (route.meta.domains ?? []).forEach((domain) => domains.add(domain));
    route.meta.form?.sections.forEach((section) =>
      section.fields.forEach((field) => {
        const name = field.type === 'translations' ? `${field.name}.${field.field}` : field.name;
        if (field.label && !fields.has(name)) fields.set(name, field.label);
      })
    );
  });
  Object.entries(routes[0]?.meta.changes ?? {}).forEach(([name, label]) => {
    if (!fields.has(name)) fields.set(name, label);
  });
  return { fields, domains: [...domains] };
}

/**
 * Libellé d'un champ modifié : celui du module, la langue ajoutée pour une traduction (translations.en.label) quand
 * le libellé ne la contient pas déjà ({locale} ou {language}), le chemin lui-même sinon
 * @param path
 * @param labels
 * @param translate
 * @param locale langue de l'interface
 */
export function changeLabel(path: string, labels: ChangeLabels, translate: Translator['t'], locale: string): string {
  const translation = /^translations\.([a-z]{2}(?:[-_][A-Za-z]{2})?)\.(.+)$/.exec(path);
  const key = labels.fields.get(translation ? `translations.${translation[2]}` : path);
  if (key === undefined) return path;
  if (!translation) return translate(key);
  const language = localeName(translation[1], locale);
  const label = translate(key, { locale: language, language });
  return label.includes(language) ? label : `${label} (${language})`;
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
