/**
 * @author Gourdon Aymeric
 * @version 2.7
 * Client de l'API v2, commun au site public et au back-office
 */
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import type { ApiResource, HydraCollection, Paginated } from '@/ts/Global/Api/Hydra.type';

export type ApiQuery = Record<string, string | number | boolean | null | undefined>;

export interface ApiClientOptions {
  /** Préfixe de l'API v2 (/api/v2) */
  baseUrl: string;
  locale: string;
  /** Token Bearer de la requête, relu à chaque appel ; absent pour les opérations anonymes */
  token?: () => string | Promise<string>;
  /** Appelé sur un 401 : la requête est rejouée une fois s'il renvoie true */
  onUnauthorized?: () => boolean | Promise<boolean>;
  /** En-têtes ajoutés à chaque requête JSON, relus à chaque appel */
  headers?: () => Record<string, string>;
}

export interface ApiWriteOptions {
  /** ETag lu avec la ressource, envoyé dans If-Match (412 si elle a changé depuis) */
  ifMatch?: string | null;
}

export interface ApiReadOptions {
  /** Interrompt la lecture */
  signal?: AbortSignal;
}

export interface ApiUploadOptions {
  /** Part du corps déjà envoyée, entre 0 et 1 */
  onProgress?: (progress: number) => void;
  /** Interrompt l'envoi */
  signal?: AbortSignal;
}

/** Fichier renvoyé par l'API, avec le nom donné par Content-Disposition */
export interface ApiFile {
  blob: Blob;
  filename: string | null;
}

interface ApiRequest {
  method: string;
  url: string;
  body?: object;
  contentType?: string;
  ifMatch?: string | null;
  signal?: AbortSignal;
}

/** En-tête d'une réponse qui demande de lancer les tâches en arrière-plan */
const BACKGROUND_TASKS_HEADER = 'X-Background-Tasks';

export class ApiClient {
  /** Une seule demande à la fois par page */
  private static runningTasks = false;

  constructor(private readonly options: ApiClientOptions) {}

  get locale(): string {
    return this.options.locale;
  }

  /**
   * En-tête Authorization d'une requête faite hors du client (Swagger UI), null sans token
   */
  async authorization(): Promise<string | null> {
    return this.options.token ? 'Bearer ' + (await this.options.token()) : null;
  }

  /**
   * Ressource par son chemin (relatif au préfixe de l'API) ou son IRI
   */
  async get<T>(path: string, query: ApiQuery = {}): Promise<T> {
    return (await this.getResource<T>(path, query)).data;
  }

  /**
   * Ressource avec son ETag, à renvoyer dans If-Match pour la modifier
   */
  async getResource<T>(path: string, query: ApiQuery = {}): Promise<ApiResource<T>> {
    const response = await this.send({ method: 'GET', url: this.buildUrl(path, query) });
    return { data: (await response.json()) as T, etag: response.headers.get('ETag') };
  }

  /**
   * Collection Hydra, avec sa position dans la pagination
   */
  async getCollection<T>(path: string, query: ApiQuery = {}, options: ApiReadOptions = {}): Promise<Paginated<T>> {
    const url = this.buildUrl(path, query);
    const response = await this.send({ method: 'GET', url, signal: options.signal });
    const collection = (await response.json()) as HydraCollection<T>;
    const page = ApiClient.pageOf(url) ?? 1;
    const lastPage = collection.view?.last ? (ApiClient.pageOf(collection.view.last) ?? page) : page;
    return { members: collection.member, total: collection.totalItems, page, lastPage, sql: collection.sql };
  }

  async post<T>(path: string, body: object): Promise<T> {
    return (await this.postResource<T>(path, body)).data;
  }

  async patch<T>(path: string, body: object, options: ApiWriteOptions = {}): Promise<T> {
    return (await this.patchResource<T>(path, body, options)).data;
  }

  /**
   * Création, avec l'ETag de la ressource créée
   */
  postResource<T>(path: string, body: object): Promise<ApiResource<T>> {
    return this.write<T>({ method: 'POST', url: this.buildUrl(path), body, contentType: 'application/ld+json' });
  }

  /**
   * Modification, avec le nouvel ETag à renvoyer à la suivante
   */
  patchResource<T>(path: string, body: object, options: ApiWriteOptions = {}): Promise<ApiResource<T>> {
    return this.write<T>({
      method: 'PATCH',
      url: this.buildUrl(path),
      body,
      contentType: 'application/merge-patch+json',
      ifMatch: options.ifMatch,
    });
  }

  /**
   * Remplacement complet, avec le nouvel ETag à renvoyer au suivant
   */
  putResource<T>(path: string, body: object, options: ApiWriteOptions = {}): Promise<ApiResource<T>> {
    return this.write<T>({
      method: 'PUT',
      url: this.buildUrl(path),
      body,
      contentType: 'application/ld+json',
      ifMatch: options.ifMatch,
    });
  }

  /**
   * GET dont la réponse est un fichier (fichier de log…)
   */
  async getFile(path: string): Promise<ApiFile> {
    const response = await this.send({ method: 'GET', url: this.buildUrl(path) });
    return { blob: await response.blob(), filename: ApiClient.filenameOf(response.headers.get('Content-Disposition')) };
  }

  /**
   * POST JSON dont la réponse est un fichier (archive…)
   */
  async postFile(path: string, body: object): Promise<ApiFile> {
    const response = await this.send({
      method: 'POST',
      url: this.buildUrl(path),
      body,
      contentType: 'application/ld+json',
    });
    return { blob: await response.blob(), filename: ApiClient.filenameOf(response.headers.get('Content-Disposition')) };
  }

  async upload<T>(path: string, form: FormData, options: ApiUploadOptions = {}): Promise<T> {
    return (await this.uploadResource<T>(path, form, options)).data;
  }

  /**
   * Envoi multipart/form-data (fichiers), avec la progression que fetch ne donne pas
   */
  async uploadResource<T>(path: string, form: FormData, options: ApiUploadOptions = {}): Promise<ApiResource<T>> {
    const url = this.buildUrl(path);
    const response = await this.authorized((authorization) => ApiClient.xhr(url, form, authorization, options));
    return ApiClient.resourceOf<T>(response);
  }

  async delete(path: string, options: ApiWriteOptions = {}): Promise<void> {
    await this.send({ method: 'DELETE', url: this.buildUrl(path), ifMatch: options.ifMatch });
  }

  private async write<T>(request: ApiRequest): Promise<ApiResource<T>> {
    return ApiClient.resourceOf<T>(await this.send(request));
  }

  private send(request: ApiRequest): Promise<Response> {
    return this.authorized(async (authorization) => {
      const headers: Record<string, string> = { ...this.options.headers?.(), Accept: 'application/ld+json' };
      if (authorization !== null) {
        headers.Authorization = authorization;
      }
      if (request.contentType) {
        headers['Content-Type'] = request.contentType;
      }
      if (request.ifMatch) {
        headers['If-Match'] = request.ifMatch;
      }
      try {
        return await fetch(request.url, {
          method: request.method,
          headers,
          body: request.body === undefined ? undefined : JSON.stringify(request.body),
          signal: request.signal,
        });
      } catch (error) {
        throw ApiError.fromNetwork(error);
      }
    });
  }

  /**
   * Exécute la requête avec le token courant, rejouée une fois après un 401 si onUnauthorized le permet
   * @param perform envoie la requête avec l'en-tête Authorization donné, null sans token
   */
  private async authorized(
    perform: (authorization: string | null) => Promise<Response>,
    retried: boolean = false
  ): Promise<Response> {
    const response = await perform(await this.authorization());
    if (response.headers.has(BACKGROUND_TASKS_HEADER)) void this.runBackgroundTasks();
    if (response.status === 401 && !retried && this.options.onUnauthorized && (await this.options.onUnauthorized())) {
      return this.authorized(perform, true);
    }
    if (!response.ok) {
      throw await ApiError.fromResponse(response);
    }
    return response;
  }

  /**
   * Lance les tâches en arrière-plan sans faire attendre l'appelant ; un échec est ignoré, la page suivante réessaie
   */
  private async runBackgroundTasks(): Promise<void> {
    if (ApiClient.runningTasks) return;
    ApiClient.runningTasks = true;
    try {
      await fetch(this.buildUrl('/background_task_runs'), {
        method: 'POST',
        headers: { Accept: 'application/ld+json' },
        keepalive: true,
      });
    } catch {
      // Réseau coupé ou page quittée
    } finally {
      ApiClient.runningTasks = false;
    }
  }

  private static async resourceOf<T>(response: Response): Promise<ApiResource<T>> {
    // 204, ou 202 sans corps
    const text = response.status === 204 ? '' : await response.text();
    const data = text === '' ? (undefined as T) : (JSON.parse(text) as T);
    return { data, etag: response.headers.get('ETag') };
  }

  /**
   * POST du formulaire par XMLHttpRequest, réponse rendue sous forme de Response ; le navigateur fixe le Content-Type
   * et sa limite
   */
  private static xhr(
    url: string,
    form: FormData,
    authorization: string | null,
    options: ApiUploadOptions
  ): Promise<Response> {
    return new Promise((resolve, reject) => {
      if (options.signal?.aborted) {
        reject(ApiError.fromNetwork(options.signal.reason));
        return;
      }
      const request = new XMLHttpRequest();
      const abort = () => request.abort();
      const settle = () => options.signal?.removeEventListener('abort', abort);
      const fail = (reason: unknown) => {
        settle();
        reject(ApiError.fromNetwork(reason));
      };

      request.open('POST', url);
      request.setRequestHeader('Accept', 'application/ld+json');
      if (authorization !== null) {
        request.setRequestHeader('Authorization', authorization);
      }
      request.upload.onprogress = (event) => {
        if (event.lengthComputable && event.total > 0) {
          options.onProgress?.(event.loaded / event.total);
        }
      };
      request.onload = () => {
        settle();
        const empty = request.status === 204 || request.status === 205 || request.status === 304;
        resolve(
          new Response(empty ? null : request.responseText, {
            status: request.status,
            statusText: request.statusText,
            headers: ApiClient.headersOf(request.getAllResponseHeaders()),
          })
        );
      };
      request.onerror = () => fail(new Error('Network error'));
      request.ontimeout = () => fail(new Error('Timeout'));
      request.onabort = () => fail(options.signal?.reason ?? new Error('Aborted'));
      options.signal?.addEventListener('abort', abort);
      request.send(form);
    });
  }

  /**
   * Nom du fichier d'un en-tête Content-Disposition, filename* (RFC 5987) en priorité
   */
  private static filenameOf(disposition: string | null): string | null {
    if (!disposition) return null;
    const encoded = /filename\*=(?:UTF-8'')?([^;]+)/i.exec(disposition);
    if (encoded) {
      try {
        return decodeURIComponent(encoded[1].trim().replace(/^"|"$/g, ''));
      } catch {
        // Encodage invalide : le nom simple est lu ensuite
      }
    }
    return /filename="?([^";]+)"?/i.exec(disposition)?.[1] ?? null;
  }

  private static headersOf(raw: string): Headers {
    const headers = new Headers();
    for (const line of raw.trim().split(/[\r\n]+/)) {
      const separator = line.indexOf(':');
      if (separator > 0) {
        headers.append(line.slice(0, separator).trim(), line.slice(separator + 1).trim());
      }
    }
    return headers;
  }

  /**
   * URL complète : chemin préfixé sauf IRI ou URL déjà renvoyée par l'API, locale ajoutée si absente
   */
  private buildUrl(path: string, query: ApiQuery = {}): string {
    const base = this.options.baseUrl.replace(/\/$/, '');
    const url = new URL(path.startsWith(base + '/') ? path : base + path, window.location.origin);
    if (!url.searchParams.has('locale')) {
      url.searchParams.set('locale', this.options.locale);
    }
    for (const [key, value] of Object.entries(query)) {
      if (value !== null && value !== undefined && value !== '') {
        url.searchParams.set(key, String(value));
      }
    }
    return url.pathname + url.search;
  }

  private static pageOf(url: string): number | null {
    const page = new URL(url, window.location.origin).searchParams.get('page');
    return page === null ? null : Number(page);
  }
}
