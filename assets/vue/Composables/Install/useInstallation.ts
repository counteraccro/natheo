/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Déroulement de l'installation : écrans, formulaires, test de la base, étapes exécutées l'une après l'autre avec
 * reprise à celle qui a échoué, état de la commande messenger:consume
 */
import { computed, reactive, ref, shallowRef, watch, type ComputedRef, type Ref, type ShallowRef } from 'vue';
import { useFormErrors, violationsFrom, type FormErrors } from '@ui';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminWorkerInformation } from '@/ts/Admin/Api/AdminSystemInformation.type';
import type {
  InstallAccountForm,
  InstallDatabaseForm,
  InstallDatabaseResult,
  InstallDatabaseServer,
  InstallScreen,
  InstallSiteForm,
  InstallStatus,
  InstallStep,
  InstallStepResult,
} from '@/ts/Install/Installation.type';

/** Écrans dans l'ordre du parcours */
export const INSTALL_SCREENS: InstallScreen[] = ['checks', 'database', 'site', 'account', 'install', 'finished'];

/** Clé de sessionStorage du jeton de l'installation commencée */
export const TOKEN_KEY = 'natheoInstallationToken';

const DEFAULT_PORTS: Record<InstallDatabaseServer, number> = { mysql: 3306, postgresql: 5432 };

type Translate = (key: string) => string;

export interface InstallationDeps {
  /** Client de l'API dans la langue affichée */
  api: () => ApiClient;
  t: Translate;
  locale: Ref<string>;
}

export interface Installation {
  screen: Ref<InstallScreen>;
  status: ShallowRef<InstallStatus | null>;
  /** Erreur affichée au-dessus de l'écran, hors champs */
  failure: Ref<string | null>;
  busy: Ref<boolean>;
  database: InstallDatabaseForm;
  databaseResult: ShallowRef<InstallDatabaseResult | null>;
  site: InstallSiteForm;
  demo: Ref<boolean>;
  account: InstallAccountForm;
  errors: Record<'database' | 'site' | 'account', FormErrors>;
  steps: ComputedRef<InstallStep[]>;
  /** Nombre d'étapes terminées */
  done: Ref<number>;
  running: Ref<boolean>;
  /** Vrai dès le lancement des étapes, jusqu'au retour sur un formulaire */
  launched: Ref<boolean>;
  worker: ShallowRef<AdminWorkerInformation | null>;
  /** Écran qui peut être rouvert depuis le plan ou le récapitulatif */
  canOpen(target: InstallScreen): boolean;
  open(target: InstallScreen): void;
  back(): void;
  load(): Promise<void>;
  testDatabase(): Promise<void>;
  submitDatabase(): Promise<void>;
  submitSite(): Promise<void>;
  submitAccount(): Promise<void>;
  run(): Promise<void>;
  loadWorker(): Promise<void>;
  /** Relit les textes venus de l'API après un changement de langue */
  refresh(): Promise<void>;
}

/**
 * Jeton de l'installation commencée dans cet onglet, gardé si la page est rechargée
 */
export function createTokenStore() {
  let token: string | null = null;
  try {
    token = sessionStorage.getItem(TOKEN_KEY);
  } catch {
    // Stockage indisponible : le jeton vaut pour la page en cours
  }
  return {
    get: (): string | null => token,
    set(value: string | null, keep = true): void {
      token = value;
      try {
        if (value !== null && keep) sessionStorage.setItem(TOKEN_KEY, value);
        else sessionStorage.removeItem(TOKEN_KEY);
      } catch {
        // Stockage indisponible
      }
    },
  };
}

export type TokenStore = ReturnType<typeof createTokenStore>;

/**
 * @param deps
 * @param token jeton envoyé par le client de l'API
 */
export function createInstallation(deps: InstallationDeps, token: TokenStore): Installation {
  const { api, t, locale } = deps;
  const screen = ref<InstallScreen>('checks');
  const status = shallowRef<InstallStatus | null>(null);
  const failure = ref<string | null>(null);
  const busy = ref(false);
  const database = reactive<InstallDatabaseForm>({
    server: 'mysql',
    host: '127.0.0.1',
    port: DEFAULT_PORTS.mysql,
    user: '',
    password: '',
    name: 'natheo',
  });
  const databaseResult = shallowRef<InstallDatabaseResult | null>(null);
  const site = reactive<InstallSiteForm>({ name: '', locale: locale.value, address: '' });
  const demo = ref(false);
  const account = reactive<InstallAccountForm>({ login: '', email: '', password: '', confirmation: '' });
  const errors = { database: useFormErrors(), site: useFormErrors(), account: useFormErrors() };
  const done = ref(0);
  const running = ref(false);
  const launched = ref(false);
  let textsOutdated = false;
  const worker = shallowRef<AdminWorkerInformation | null>(null);
  const steps = computed<InstallStep[]>(() => [
    'configuration',
    'schema',
    'data',
    ...(demo.value ? (['demo'] as const) : []),
    'finish',
  ]);

  // Un accès modifié demande un nouveau test
  watch(database, () => (databaseResult.value = null), { flush: 'sync' });
  watch(
    () => database.server,
    (server, previous) => {
      if (Number(database.port) === DEFAULT_PORTS[previous]) database.port = DEFAULT_PORTS[server];
    }
  );

  const messageOf = (error: unknown): string => {
    if (!(error instanceof ApiError) || error.status === 0) return t('installation.error.network');
    if (error.status === 429) return t('installation.error.throttled');
    return error.detail || t('installation.error.step_failed');
  };

  /**
   * Exécute un appel, range ses violations dans le formulaire et affiche les autres erreurs
   */
  const attempt = async (form: FormErrors | null, call: () => Promise<void>): Promise<boolean> => {
    busy.value = true;
    failure.value = null;
    form?.clearAll();
    try {
      await call();
      return true;
    } catch (error) {
      const violations = error instanceof ApiError && error.status === 422 ? violationsFrom(error.body) : [];
      if (form !== null && violations.length > 0) form.set(violations);
      else failure.value = messageOf(error);
      return false;
    } finally {
      busy.value = false;
    }
  };

  const databaseBody = () => ({ ...database, port: Number(database.port) });

  const next = (): void => {
    screen.value = INSTALL_SCREENS[INSTALL_SCREENS.indexOf(screen.value) + 1];
  };

  const runStep = async (step: InstallStep): Promise<void> => {
    const body =
      step === 'configuration'
        ? databaseBody()
        : step === 'data'
          ? { site, account: { login: account.login, email: account.email, password: account.password } }
          : {};
    const result = await api().post<InstallStepResult>(`/installation/steps/${step}`, body);
    if (step === 'configuration') {
      token.set(result.token);
      if (status.value !== null) status.value = { ...status.value, state: 'resumable' };
    }
    if (step === 'finish') token.set(result.token, false);
  };

  const installation: Installation = {
    screen,
    status,
    failure,
    busy,
    database,
    databaseResult,
    site,
    demo,
    account,
    errors,
    steps,
    done,
    running,
    launched,
    worker,
    canOpen(target: InstallScreen): boolean {
      return (
        screen.value !== 'finished' &&
        !running.value &&
        INSTALL_SCREENS.indexOf(target) < INSTALL_SCREENS.indexOf(screen.value)
      );
    },
    open(target: InstallScreen): void {
      if (!installation.canOpen(target)) return;
      failure.value = null;
      launched.value = false;
      done.value = 0;
      screen.value = target;
      if (textsOutdated) void installation.refresh();
    },
    back(): void {
      installation.open(INSTALL_SCREENS[INSTALL_SCREENS.indexOf(screen.value) - 1]);
    },
    async load(): Promise<void> {
      await attempt(null, async () => {
        const loaded = await api().get<InstallStatus>('/installation');
        if (status.value === null) {
          site.address = loaded.siteAddress;
          if (loaded.databaseServers.length > 0 && !loaded.databaseServers.includes(database.server)) {
            database.server = loaded.databaseServers[0];
          }
        }
        status.value = loaded;
      });
    },
    async testDatabase(): Promise<void> {
      await attempt(errors.database, async () => {
        databaseResult.value = await api().post<InstallDatabaseResult>('/installation/database_check', databaseBody());
      });
    },
    async submitDatabase(): Promise<void> {
      if (databaseResult.value === null) await installation.testDatabase();
      if (databaseResult.value?.usable) next();
    },
    async submitSite(): Promise<void> {
      if (await attempt(errors.site, () => api().post('/installation/site_check', site))) next();
    },
    async submitAccount(): Promise<void> {
      const { confirmation, ...body } = account;
      const valid = await attempt(errors.account, () => api().post('/installation/account_check', body));
      if (confirmation !== account.password) {
        const others = Object.entries(errors.account.all.value).flatMap(([propertyPath, messages]) =>
          messages.map((message) => ({ propertyPath, message }))
        );
        const message = t('installation.account.confirmation_error');
        errors.account.set([...others, { propertyPath: 'confirmation', message }]);
        return;
      }
      if (valid) next();
    },
    async run(): Promise<void> {
      if (running.value) return;
      launched.value = true;
      running.value = true;
      failure.value = null;
      try {
        while (done.value < steps.value.length) {
          const step = steps.value[done.value];
          try {
            await runStep(step);
          } catch (error) {
            // Réponse perdue d'une finalisation réussie : le site est déjà installé
            if (step !== 'finish' || !(error instanceof ApiError) || error.status !== 404) throw error;
            token.set(null);
          }
          done.value++;
        }
        screen.value = 'finished';
      } catch (error) {
        failure.value = messageOf(error);
      } finally {
        running.value = false;
      }
    },
    async loadWorker(): Promise<void> {
      if (token.get() === null) return;
      try {
        worker.value = await api().get<AdminWorkerInformation>('/installation/worker');
      } catch {
        // État inconnu, la liste des commandes suffit
      }
    },
    async refresh(): Promise<void> {
      // Pendant les étapes ou après un échec, la relecture effacerait l'erreur : elle attend le retour sur un formulaire
      textsOutdated = launched.value;
      if (screen.value === 'finished' || launched.value) return;
      const tested = databaseResult.value !== null;
      Object.values(errors).forEach((form) => form.clearAll());
      await installation.load();
      if (tested) await installation.testDatabase();
    },
  };
  return installation;
}
