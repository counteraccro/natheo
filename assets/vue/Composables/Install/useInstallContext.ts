/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contexte de la page d'installation : langue affichée, traducteur, textes du design system et déroulement
 */
import { computed, inject, reactive, ref, watch, type ComputedRef, type InjectionKey, type Ref } from 'vue';
import { buildUiLabels, type UiLabels } from '@ui';
import { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import { createTranslator, type Translator } from '@/vue/Composables/Admin/useTranslate';
import { createInstallation, createTokenStore, type Installation } from '@/vue/Composables/Install/useInstallation';
import type { InstallBootstrap, InstallLanguage } from '@/ts/Install/Installation.type';

export interface InstallContext {
  bootstrap: InstallBootstrap;
  locale: Ref<string>;
  language: ComputedRef<InstallLanguage>;
  t: Translator['t'];
  labels: UiLabels;
  installation: Installation;
}

export const INSTALL_CONTEXT: InjectionKey<InstallContext> = Symbol('installContext');

/** En-tête du jeton de l'installation en cours */
const TOKEN_HEADER = 'X-Installation-Token';

/**
 * Crée le contexte ; changer locale traduit la page sur place et garde la saisie
 * @param bootstrap
 */
export function createInstallContext(bootstrap: InstallBootstrap): InstallContext {
  const locale = ref(bootstrap.locale);
  const language = computed(() => bootstrap.languages[locale.value]);
  const token = createTokenStore();
  const translators = new Map<string, Translator>();
  const clients = new Map<string, ApiClient>();

  for (const [code, { messages }] of Object.entries(bootstrap.languages)) {
    translators.set(
      code,
      createTranslator(code, messages, () => Promise.reject(new Error('Catalogue absent')))
    );
    clients.set(
      code,
      new ApiClient({
        baseUrl: bootstrap.api,
        locale: code,
        headers: (): Record<string, string> => {
          const value = token.get();
          return value === null ? {} : { [TOKEN_HEADER]: value };
        },
      })
    );
  }

  const t: Translator['t'] = (key, params) => (translators.get(locale.value) as Translator).t(key, params);
  const labels = reactive(buildUiLabels(t)) as UiLabels;
  const installation = createInstallation({ api: () => clients.get(locale.value) as ApiClient, t, locale }, token);

  watch(locale, (code) => {
    Object.assign(labels, buildUiLabels(t));
    document.documentElement.lang = code;
    window.history.replaceState(null, '', language.value.urls.page);
    void installation.refresh();
  });

  return { bootstrap, locale, language, t, labels, installation };
}

export function useInstallContext(): InstallContext {
  const context = inject(INSTALL_CONTEXT);
  if (context === undefined) {
    throw new Error('Contexte de la page d’installation absent');
  }
  return context;
}
