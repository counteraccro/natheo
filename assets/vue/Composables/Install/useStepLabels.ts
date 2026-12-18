/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Noms des étapes du parcours d'installation, dans la langue affichée
 */
import { computed, type ComputedRef } from 'vue';
import { useInstallContext } from '@/vue/Composables/Install/useInstallContext';
import type { InstallScreen } from '@/ts/Install/Installation.type';

export function useStepLabels(): ComputedRef<Record<InstallScreen, string>> {
  const { t } = useInstallContext();
  return computed(() => ({
    checks: t('installation.step.checks'),
    database: t('installation.step.database'),
    site: t('installation.step.site'),
    account: t('installation.step.account'),
    install: t('installation.step.install'),
    finished: t('installation.step.finished'),
  }));
}
