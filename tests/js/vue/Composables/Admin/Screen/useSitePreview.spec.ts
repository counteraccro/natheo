import { describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { defineComponent, nextTick, reactive, ref } from 'vue';
import { useSitePreview, type SitePreview } from '@/vue/Composables/Admin/Screen/useSitePreview';

/** Message reçu par l'écran depuis la fenêtre `from` */
const receive = async (from: unknown, message: Record<string, unknown>): Promise<void> => {
  window.dispatchEvent(
    new MessageEvent('message', {
      data: { source: 'natheo-preview', ...message },
      origin: window.location.origin,
      source: from as Window,
    })
  );
  await nextTick();
};

/** Écran monté avec un cadre simulé */
function previewScreen() {
  const postMessage = vi.fn();
  const target = { postMessage };
  const locale = ref('fr');
  const tag = reactive({ label: 'Été', color: '#112233' });
  let preview!: SitePreview;
  const wrapper = mount(
    defineComponent({
      setup() {
        preview = useSitePreview({
          frame: () => ({ contentWindow: target }) as unknown as HTMLIFrameElement,
          data: () => tag,
          locale,
          minHeight: 64,
        });
        return () => null;
      },
    })
  );
  const sent = () => postMessage.mock.calls.map(([message]) => message);
  return { wrapper, target, postMessage, locale, tag, preview, sent };
}

describe('useSitePreview', () => {
  it('attend que l’aperçu soit prêt, puis envoie les données et chaque modification', async () => {
    const { wrapper, target, postMessage, tag, sent } = previewScreen();
    tag.label = 'Hiver';
    await nextTick();
    expect(postMessage).not.toHaveBeenCalled();

    await receive(target, { type: 'ready' });
    expect(sent()).toEqual([
      { source: 'natheo-preview', type: 'data', data: { label: 'Hiver', color: '#112233' } },
      { source: 'natheo-preview', type: 'scheme', dark: false },
    ]);

    postMessage.mockClear();
    tag.label = 'Automne';
    await nextTick();
    expect(sent()[0].data.label).toBe('Automne');
    wrapper.unmount();
  });

  it('envoie le mode sombre choisi et suit celui changé dans l’aperçu', async () => {
    const { wrapper, target, preview, sent } = previewScreen();
    await receive(target, { type: 'ready' });
    preview.dark.value = true;
    await nextTick();
    expect(sent().pop()).toEqual({ source: 'natheo-preview', type: 'scheme', dark: true });

    await receive(target, { type: 'scheme', dark: false });
    expect(preview.dark.value).toBe(false);
    wrapper.unmount();
  });

  it('garde la hauteur minimale et ignore une autre fenêtre', async () => {
    const { wrapper, target, preview } = previewScreen();
    await receive(target, { type: 'height', height: 180 });
    expect(preview.height.value).toBe(180);
    await receive(target, { type: 'height', height: 10 });
    expect(preview.height.value).toBe(64);
    await receive({ postMessage: vi.fn() }, { type: 'height', height: 300 });
    expect(preview.height.value).toBe(64);
    wrapper.unmount();
  });

  it('attend de nouveau l’aperçu après un changement de langue', async () => {
    const { wrapper, target, postMessage, locale, tag, preview } = previewScreen();
    await receive(target, { type: 'ready' });
    await receive(target, { type: 'height', height: 180 });
    locale.value = 'en';
    await nextTick();
    expect(preview.height.value).toBe(64);

    postMessage.mockClear();
    tag.label = 'Summer';
    await nextTick();
    expect(postMessage).not.toHaveBeenCalled();
    await receive(target, { type: 'ready' });
    expect(postMessage).toHaveBeenCalledTimes(2);
    wrapper.unmount();
  });

  it('n’écoute plus après le démontage', async () => {
    const { wrapper, target, preview } = previewScreen();
    wrapper.unmount();
    await receive(target, { type: 'height', height: 180 });
    expect(preview.height.value).toBe(64);
  });
});
