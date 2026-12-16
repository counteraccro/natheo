import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type { SwaggerRequest, SwaggerUiBundle } from '@/vue/Composables/Admin/ApiDoc/swaggerUi';

/** Module rechargé à chaque test : le chargement est mémorisé au niveau du module */
const loadModule = () => import('@/vue/Composables/Admin/ApiDoc/swaggerUi');

/** Éléments ajoutés au head, sans les charger */
let appended: Element[] = [];
const scriptOf = (): HTMLScriptElement => appended.find((node) => node instanceof HTMLScriptElement)!;

describe('loadSwaggerUi', () => {
  beforeEach(() => {
    vi.resetModules();
    appended = [];
    vi.spyOn(document.head, 'append').mockImplementation((...nodes) => {
      appended.push(...(nodes as Element[]));
    });
  });
  afterEach(() => {
    vi.restoreAllMocks();
    delete window.SwaggerUIBundle;
  });

  it('charge la feuille dans sa couche et le script une seule fois, avec le nonce', async () => {
    const { loadSwaggerUi } = await loadModule();
    const bundle = Object.assign(vi.fn(), { presets: { apis: {} } }) as unknown as SwaggerUiBundle;
    const first = loadSwaggerUi('/bundles/apiplatform/swagger-ui/', 'n0nce');
    const second = loadSwaggerUi('/bundles/apiplatform/swagger-ui/', 'n0nce');

    const style = appended.find((node) => node instanceof HTMLStyleElement) as HTMLStyleElement;
    expect(style.textContent).toBe('@import url("/bundles/apiplatform/swagger-ui/swagger-ui.css") layer(swagger-ui);');
    expect(style.nonce).toBe('n0nce');
    expect(appended).toHaveLength(2);
    expect(scriptOf().nonce).toBe('n0nce');

    window.SwaggerUIBundle = bundle;
    scriptOf().onload?.(new Event('load'));
    await expect(first).resolves.toBe(bundle);
    expect(second).toBe(first);
  });

  it('retire les fichiers après un échec et permet un nouvel essai', async () => {
    const { loadSwaggerUi, SwaggerUiLoadError } = await loadModule();
    const failed = loadSwaggerUi('/assets/', '');
    scriptOf().onerror?.(new Event('error'));
    await expect(failed).rejects.toBeInstanceOf(SwaggerUiLoadError);

    void loadSwaggerUi('/assets/', '');
    expect(appended).toHaveLength(4);
  });
});

describe('renderSwaggerUi', () => {
  it('ajoute l’en-tête Authorization de la session à chaque appel', async () => {
    const { renderSwaggerUi } = await loadModule();
    const bundle = Object.assign(vi.fn(), { presets: { apis: 'apis' } }) as unknown as SwaggerUiBundle;
    const node = document.createElement('div');
    let header: string | null = 'Bearer token-1';
    renderSwaggerUi(bundle, node, { openapi: '3.1.0' }, '/api/v2', async () => header);

    const options = vi.mocked(bundle).mock.calls[0][0] as {
      domNode: HTMLElement;
      presets: unknown[];
      requestInterceptor: (request: SwaggerRequest) => Promise<SwaggerRequest>;
    };
    expect(options.domNode).toBe(node);
    expect(options.presets).toEqual(['apis']);
    expect((await options.requestInterceptor({ url: '/api/v2/info', headers: {} })).headers.Authorization).toBe(
      'Bearer token-1'
    );
    expect(
      (await options.requestInterceptor({ url: `${window.location.origin}/api/v2/info`, headers: {} })).headers
        .Authorization
    ).toBe('Bearer token-1');
    expect(
      (await options.requestInterceptor({ url: 'https://ailleurs.test/api/v2/info', headers: {} })).headers
    ).toEqual({});
    expect((await options.requestInterceptor({ url: '/api/v2-bis/info', headers: {} })).headers).toEqual({});
    header = null;
    expect((await options.requestInterceptor({ url: '/api/v2/info', headers: {} })).headers).toEqual({});
  });
});

describe('isApiUrl', () => {
  it('reconnaît les adresses de même origine sous le préfixe', async () => {
    const { isApiUrl } = await loadModule();
    const origin = 'https://site.test';
    expect(isApiUrl('/api/v2/admin/account', '/api/v2', origin)).toBe(true);
    expect(isApiUrl('https://site.test/api/v2', '/api/v2', origin)).toBe(true);
    expect(isApiUrl('https://autre.test/api/v2/admin/account', '/api/v2', origin)).toBe(false);
    expect(isApiUrl('/api/v1/pages', '/api/v2', origin)).toBe(false);
    expect(isApiUrl('/api/v2-bis', '/api/v2', origin)).toBe(false);
  });
});
