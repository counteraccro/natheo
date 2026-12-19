import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ApiClient, type ApiClientOptions } from '@/vue/Composables/Global/Api/ApiClient';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';

function json(body: unknown, status: number = 200, headers: Record<string, string> = {}): Response {
  return new Response(status === 204 ? null : JSON.stringify(body), { status, headers });
}

function mockFetch(...responses: Response[]) {
  const fetchMock = vi.fn<typeof fetch>();
  for (const response of responses) {
    fetchMock.mockResolvedValueOnce(response);
  }
  vi.stubGlobal('fetch', fetchMock);
  return fetchMock;
}

function client(options: Partial<ApiClientOptions> = {}): ApiClient {
  return new ApiClient({ baseUrl: '/api/v2', locale: 'fr', token: () => 'token-1', ...options });
}

function headersOf(fetchMock: ReturnType<typeof mockFetch>, call: number = 0): Record<string, string> {
  return fetchMock.mock.calls[call][1]?.headers as Record<string, string>;
}

describe('ApiClient', () => {
  it('préfixe le chemin, ajoute la locale et les paramètres non vides', async () => {
    const fetchMock = mockFetch(json({ id: 1 }));
    await client().get('/pages', { slug: 'accueil', page: null, empty: '' });
    expect(fetchMock.mock.calls[0][0]).toBe('/api/v2/pages?locale=fr&slug=accueil');
  });

  it('garde une IRI renvoyée par l’API et sa locale', async () => {
    const fetchMock = mockFetch(json({ id: 1 }));
    await client().get('/api/v2/pages/3?locale=en');
    expect(fetchMock.mock.calls[0][0]).toBe('/api/v2/pages/3?locale=en');
  });

  it('envoie le token relu à chaque appel', async () => {
    const fetchMock = mockFetch(json({}), json({}));
    let token = 'token-1';
    const api = client({ token: async () => token });
    await api.get('/me');
    token = 'token-2';
    await api.get('/me');
    expect(headersOf(fetchMock, 0).Authorization).toBe('Bearer token-1');
    expect(headersOf(fetchMock, 1).Authorization).toBe('Bearer token-2');
  });

  it('ajoute les en-têtes fournis, relus à chaque appel', async () => {
    const fetchMock = mockFetch(json({}), json({}));
    let value = 'a';
    const api = client({ headers: () => ({ 'X-Test': value }) });
    await api.get('/me');
    value = 'b';
    await api.post('/me', {});
    expect(headersOf(fetchMock, 0)['X-Test']).toBe('a');
    expect(headersOf(fetchMock, 1)['X-Test']).toBe('b');
  });

  it('donne l’en-tête Authorization courant, null sans token', async () => {
    let token = 'token-1';
    const api = client({ token: async () => token });
    expect(await api.authorization()).toBe('Bearer token-1');
    token = 'token-2';
    expect(await api.authorization()).toBe('Bearer token-2');
    expect(await new ApiClient({ baseUrl: '/api/v2', locale: 'fr' }).authorization()).toBeNull();
  });

  it('lit une collection Hydra et sa pagination', async () => {
    mockFetch(json({ member: [{ id: 1 }], totalItems: 45, view: { '@id': '/x', last: '/api/v2/tags?page=3' } }));
    const page = await client().getCollection('/tags', { page: 2 });
    expect(page).toEqual({ members: [{ id: 1 }], total: 45, page: 2, lastPage: 3 });
  });

  it('transmet à fetch le signal de la lecture d’une collection', async () => {
    const fetchMock = mockFetch(json({ member: [], totalItems: 0 }));
    const controller = new AbortController();
    await client().getCollection('/tags', {}, { signal: controller.signal });
    expect(fetchMock.mock.calls[0][1]?.signal).toBe(controller.signal);
  });

  it('renvoie la ressource avec son ETag', async () => {
    mockFetch(json({ id: 4 }, 200, { ETag: 'W/"abc"' }));
    expect(await client().getResource('/admin/tags/4')).toEqual({ data: { id: 4 }, etag: 'W/"abc"' });
  });

  it('envoie If-Match et le format merge-patch sur un PATCH', async () => {
    const fetchMock = mockFetch(json({ id: 4 }));
    await client().patch('/admin/tags/4', { label: 'A' }, { ifMatch: '"abc"' });
    expect(fetchMock.mock.calls[0][1]?.method).toBe('PATCH');
    expect(fetchMock.mock.calls[0][1]?.body).toBe('{"label":"A"}');
    expect(headersOf(fetchMock)).toMatchObject({ 'If-Match': '"abc"', 'Content-Type': 'application/merge-patch+json' });
  });

  it('envoie If-Match et le format JSON-LD sur un PUT', async () => {
    const fetchMock = mockFetch(json({ id: 4 }, 200, { ETag: '"v2"' }));
    expect(await client().putResource('/admin/page_drafts/4', { title: 'A' }, { ifMatch: '"v1"' })).toEqual({
      data: { id: 4 },
      etag: '"v2"',
    });
    expect(fetchMock.mock.calls[0][1]?.method).toBe('PUT');
    expect(headersOf(fetchMock)).toMatchObject({ 'If-Match': '"v1"', 'Content-Type': 'application/ld+json' });
  });

  it('renvoie le nouvel ETag après une création ou une modification', async () => {
    mockFetch(json({ id: 5 }, 201, { ETag: '"v1"' }), json({ id: 5 }, 200, { ETag: '"v2"' }));
    expect(await client().postResource('/admin/tags', { label: 'A' })).toEqual({ data: { id: 5 }, etag: '"v1"' });
    expect(await client().patchResource('/admin/tags/5', { label: 'B' }, { ifMatch: '"v1"' })).toEqual({
      data: { id: 5 },
      etag: '"v2"',
    });
  });

  it('supprime avec If-Match et accepte un 204', async () => {
    const fetchMock = mockFetch(json(null, 204));
    await expect(client().delete('/admin/tags/4', { ifMatch: '"abc"' })).resolves.toBeUndefined();
    expect(fetchMock.mock.calls[0][1]?.method).toBe('DELETE');
    expect(headersOf(fetchMock)['If-Match']).toBe('"abc"');
  });

  it('envoie une opération anonyme sans Authorization et accepte un 202 sans corps', async () => {
    const fetchMock = mockFetch(new Response(null, { status: 202 }));
    const anonymous = new ApiClient({ baseUrl: '/api/v2', locale: 'fr' });
    await expect(anonymous.post('/password_reset_requests', { email: 'a@b.test' })).resolves.toBeUndefined();
    expect(headersOf(fetchMock)).not.toHaveProperty('Authorization');
  });

  it('lance les tâches en arrière-plan demandées par une réponse, une fois à la fois, sans token', async () => {
    const asked = () => new Response('{"id":1}', { status: 200, headers: { 'X-Background-Tasks': '1' } });
    let finish: (response: Response) => void = () => {};
    const fetchMock = vi.fn((url: string, init?: RequestInit) =>
      url.startsWith('/api/v2/background_task_runs') && init?.method === 'POST'
        ? new Promise<Response>((resolve) => (finish = resolve))
        : Promise.resolve(asked())
    );
    vi.stubGlobal('fetch', fetchMock);
    const runs = () => fetchMock.mock.calls.filter(([url]) => url.startsWith('/api/v2/background_task_runs'));

    await expect(client().get('/a')).resolves.toEqual({ id: 1 });
    await client().get('/b');
    expect(runs()).toHaveLength(1);
    expect(runs()[0][1]?.headers).not.toHaveProperty('Authorization');

    finish(new Response(null, { status: 204 }));
    await new Promise((resolve) => setTimeout(resolve));
    await client().get('/c');
    expect(runs()).toHaveLength(2);
    finish(new Response(null, { status: 204 }));
    await new Promise((resolve) => setTimeout(resolve));
  });

  it('n’envoie pas If-Match sans ETag', async () => {
    const fetchMock = mockFetch(json({}));
    await client().patch('/admin/tags/4', {});
    expect(headersOf(fetchMock)).not.toHaveProperty('If-Match');
  });

  it('rejoue une fois la requête après un 401 si onUnauthorized renvoie true', async () => {
    const fetchMock = mockFetch(json({ title: 'Unauthorized' }, 401), json({ id: 1 }));
    let token = 'expiré';
    const onUnauthorized = vi.fn(async () => {
      token = 'neuf';
      return true;
    });
    const data = await client({ token: () => token, onUnauthorized }).get('/me');
    expect(data).toEqual({ id: 1 });
    expect(onUnauthorized).toHaveBeenCalledOnce();
    expect(headersOf(fetchMock, 1).Authorization).toBe('Bearer neuf');
  });

  it('ne rejoue pas une seconde fois et renvoie l’erreur', async () => {
    mockFetch(json({ title: 'Unauthorized' }, 401), json({ title: 'Unauthorized' }, 401));
    const onUnauthorized = vi.fn(() => true);
    await expect(client({ onUnauthorized }).get('/me')).rejects.toMatchObject({ status: 401 });
    expect(onUnauthorized).toHaveBeenCalledOnce();
  });

  it('ne rejoue pas si onUnauthorized renvoie false', async () => {
    const fetchMock = mockFetch(json({ title: 'Unauthorized' }, 401));
    await expect(client({ onUnauthorized: () => false }).get('/me')).rejects.toBeInstanceOf(ApiError);
    expect(fetchMock).toHaveBeenCalledOnce();
  });

  it('garde le corps problem+json dans l’erreur', async () => {
    const violations = [{ propertyPath: 'label', message: 'Obligatoire' }];
    mockFetch(json({ title: 'Erreur de validation', detail: 'label: Obligatoire', violations }, 422));
    const error = (await client()
      .post('/admin/tags', {})
      .catch((e: unknown) => e)) as ApiError;
    expect(error).toMatchObject({ status: 422, title: 'Erreur de validation', detail: 'label: Obligatoire' });
    expect(error.body).toMatchObject({ violations });
  });

  it('transforme une erreur réseau en ApiError de statut 0', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')));
    await expect(client().get('/me')).rejects.toMatchObject({ status: 0, title: 'Failed to fetch' });
  });

  it('renvoie le fichier d’un POST avec son nom, filename* en priorité', async () => {
    const fetchMock = mockFetch(
      new Response('zip', {
        status: 200,
        headers: { 'Content-Disposition': 'attachment; filename="a.zip"; filename*=UTF-8\'\'m%C3%A9dias.zip' },
      }),
      new Response('zip', { status: 200, headers: { 'Content-Disposition': 'attachment; filename="b.zip"' } }),
      new Response('zip', { status: 200 })
    );
    const first = await client().postFile('/admin/media_archives', { medias: [] });
    expect(first.filename).toBe('médias.zip');
    expect(await first.blob.text()).toBe('zip');
    expect(fetchMock.mock.calls[0][1]?.body).toBe('{"medias":[]}');
    expect((await client().postFile('/x', {})).filename).toBe('b.zip');
    expect((await client().postFile('/x', {})).filename).toBeNull();
  });

  describe('upload', () => {
    /** Faux XMLHttpRequest : enregistre la requête, la réponse est donnée par respond() */
    class FakeXhr {
      static instances: FakeXhr[] = [];
      method = '';
      url = '';
      headers: Record<string, string> = {};
      body: unknown = null;
      status = 0;
      statusText = '';
      responseText = '';
      responseHeaders = '';
      upload: { onprogress: ((event: ProgressEvent) => void) | null } = { onprogress: null };
      onload: (() => void) | null = null;
      onerror: (() => void) | null = null;
      ontimeout: (() => void) | null = null;
      onabort: (() => void) | null = null;

      constructor() {
        FakeXhr.instances.push(this);
      }
      open(method: string, url: string) {
        this.method = method;
        this.url = url;
      }
      setRequestHeader(name: string, value: string) {
        this.headers[name] = value;
      }
      send(body: unknown) {
        this.body = body;
      }
      abort() {
        this.onabort?.();
      }
      getAllResponseHeaders() {
        return this.responseHeaders;
      }
      respond(status: number, body: unknown, headers: string = '') {
        this.status = status;
        this.responseText = body === null ? '' : JSON.stringify(body);
        this.responseHeaders = headers;
        this.onload?.();
      }
    }

    /** Laisse le client lire le token avant d'ouvrir la requête */
    const opened = async (index: number = 0): Promise<FakeXhr> => {
      await vi.waitFor(() => expect(FakeXhr.instances[index]).toBeDefined());
      return FakeXhr.instances[index];
    };

    beforeEach(() => {
      FakeXhr.instances = [];
      vi.stubGlobal('XMLHttpRequest', FakeXhr);
    });

    it('envoie le formulaire sans Content-Type, avec le token, et renvoie la ressource et son ETag', async () => {
      const form = new FormData();
      form.append('file', new Blob(['x']), 'a.png');
      const promise = client().uploadResource('/admin/medias', form);
      const xhr = await opened();
      xhr.respond(201, { id: 9 }, 'ETag: "v1"\r\ncontent-type: application/ld+json\r\n');
      expect(await promise).toEqual({ data: { id: 9 }, etag: '"v1"' });
      expect(xhr.method).toBe('POST');
      expect(xhr.url).toBe('/api/v2/admin/medias?locale=fr');
      expect(xhr.body).toBe(form);
      expect(xhr.headers).toEqual({ Accept: 'application/ld+json', Authorization: 'Bearer token-1' });
    });

    it('donne la progression de l’envoi entre 0 et 1', async () => {
      const onProgress = vi.fn();
      const promise = client().upload('/admin/medias', new FormData(), { onProgress });
      const xhr = await opened();
      xhr.upload.onprogress?.({ lengthComputable: true, loaded: 25, total: 100 } as ProgressEvent);
      xhr.upload.onprogress?.({ lengthComputable: false, loaded: 50, total: 0 } as ProgressEvent);
      xhr.respond(201, { id: 1 });
      await promise;
      expect(onProgress.mock.calls).toEqual([[0.25]]);
    });

    it('garde le corps problem+json dans l’erreur', async () => {
      const promise = client().upload('/admin/medias', new FormData());
      (await opened()).respond(409, { title: 'Conflit', detail: 'Déjà présent', instance: '/api/v2/admin/medias/3' });
      await expect(promise).rejects.toMatchObject({
        status: 409,
        title: 'Conflit',
        body: { instance: '/api/v2/admin/medias/3' },
      });
    });

    it('rend une erreur sans corps JSON, comme un 413 du serveur web', async () => {
      const promise = client().upload('/admin/medias', new FormData());
      const xhr = await opened();
      xhr.statusText = 'Payload Too Large';
      xhr.status = 413;
      xhr.responseText = '<html>413</html>';
      xhr.onload?.();
      await expect(promise).rejects.toMatchObject({ status: 413, title: 'Payload Too Large', body: null });
    });

    it('rejoue une fois l’envoi après un 401 avec le nouveau token', async () => {
      let token = 'expiré';
      const onUnauthorized = vi.fn(async () => {
        token = 'neuf';
        return true;
      });
      const promise = client({ token: () => token, onUnauthorized }).upload('/admin/medias', new FormData());
      (await opened(0)).respond(401, { title: 'Unauthorized' });
      const retry = await opened(1);
      retry.respond(201, { id: 2 });
      expect(await promise).toEqual({ id: 2 });
      expect(retry.headers.Authorization).toBe('Bearer neuf');
    });

    it('transforme une coupure en ApiError de statut 0', async () => {
      const promise = client().upload('/admin/medias', new FormData());
      (await opened()).onerror?.();
      await expect(promise).rejects.toMatchObject({ status: 0 });
    });

    it('s’interrompt sur le signal, avant ou pendant l’envoi', async () => {
      const controller = new AbortController();
      const promise = client().upload('/admin/medias', new FormData(), { signal: controller.signal });
      await opened();
      controller.abort();
      await expect(promise).rejects.toMatchObject({ status: 0 });

      await expect(
        client().upload('/admin/medias', new FormData(), { signal: controller.signal })
      ).rejects.toMatchObject({ status: 0 });
      expect(FakeXhr.instances).toHaveLength(1);
    });
  });
});
