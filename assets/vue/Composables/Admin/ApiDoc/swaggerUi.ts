/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Swagger UI servi par API Platform : chargement unique des fichiers du bundle et rendu d'une spécification
 */

/** Requête préparée par Swagger UI avant son envoi */
export interface SwaggerRequest {
  url: string;
  headers: Record<string, string>;
}

/** Fonction globale SwaggerUIBundle de swagger-ui-bundle.js */
export interface SwaggerUiBundle {
  (options: Record<string, unknown>): unknown;
  presets: { apis: unknown };
}

declare global {
  interface Window {
    SwaggerUIBundle?: SwaggerUiBundle;
  }
}

/** Échec du chargement des fichiers de Swagger UI */
export class SwaggerUiLoadError extends Error {}

/** Nom de la couche CSS de Swagger UI : l'habillage, hors couche, passe devant ses règles */
export const SWAGGER_LAYER = 'swagger-ui';

let loading: Promise<SwaggerUiBundle> | null = null;

/**
 * Charge la feuille de style dans sa couche et le script, une seule fois par page ; un échec permet un nouvel essai
 * @param base dossier des fichiers, terminé par une barre oblique
 * @param nonce nonce de la page, exigé par la CSP
 * @param doc
 */
export function loadSwaggerUi(base: string, nonce: string, doc: Document = document): Promise<SwaggerUiBundle> {
  loading ??= new Promise<SwaggerUiBundle>((resolve, reject) => {
    const style = doc.createElement('style');
    style.nonce = nonce;
    style.textContent = `@import url("${base}swagger-ui.css") layer(${SWAGGER_LAYER});`;
    // Ajoutée après les feuilles de l'application : sa couche passe devant celles de Tailwind
    doc.head.append(style);

    const script = doc.createElement('script');
    script.src = `${base}swagger-ui-bundle.js`;
    script.nonce = nonce;
    const fail = () => {
      style.remove();
      script.remove();
      loading = null;
      reject(new SwaggerUiLoadError(`${base}swagger-ui-bundle.js`));
    };
    script.onload = () => {
      const bundle = doc.defaultView?.SwaggerUIBundle;
      if (bundle) resolve(bundle);
      else fail();
    };
    script.onerror = fail;
    doc.head.append(script);
  });
  return loading;
}

/**
 * Indique si l'adresse vise l'API du site, même origine et sous le préfixe
 * @param url adresse absolue ou relative à la page
 * @param prefix préfixe de l'API, sans barre oblique finale
 * @param origin
 */
export function isApiUrl(url: string, prefix: string, origin: string = window.location.origin): boolean {
  const target = new URL(url, origin);
  return target.origin === origin && (target.pathname === prefix || target.pathname.startsWith(`${prefix}/`));
}

/**
 * Rend la spécification dans le nœud ; chaque appel de « Try it out » vers l'API du site reçoit l'en-tête
 * Authorization de la session
 * @param bundle
 * @param domNode
 * @param spec
 * @param prefix préfixe de l'API, seules ses adresses reçoivent le token
 * @param authorization en-tête de la prochaine requête, null sans token
 */
export function renderSwaggerUi(
  bundle: SwaggerUiBundle,
  domNode: HTMLElement,
  spec: object,
  prefix: string,
  authorization: () => Promise<string | null>
): void {
  bundle({
    spec,
    domNode,
    layout: 'BaseLayout',
    presets: [bundle.presets.apis],
    deepLinking: false,
    docExpansion: 'none',
    filter: true,
    defaultModelsExpandDepth: -1,
    requestInterceptor: async (request: SwaggerRequest): Promise<SwaggerRequest> => {
      if (!isApiUrl(request.url, prefix)) return request;
      const header = await authorization();
      if (header !== null) request.headers.Authorization = header;
      return request;
    },
  });
}
