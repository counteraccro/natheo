import { describe, expect, it } from 'vitest';
import { writeMailPreview } from '@/vue/Composables/Admin/Mail/mailPreviewFrame';

describe('writeMailPreview', () => {
  it('écrit l’email sans script, styles en ligne passés par le CSSOM', () => {
    // jsdom ne charge pas les iframes : document et fenêtre donnés à la main
    const target = document.implementation.createHTMLDocument();
    const frame = { contentDocument: target, contentWindow: window } as unknown as HTMLIFrameElement;
    writeMailPreview(
      frame,
      '<!DOCTYPE html><html><head><style>h1 { color: red; }</style><script>alert(1)</script></head>' +
        '<body><h1 style="margin: 0px">Bonjour</h1><p style="font-weight: bold">Texte</p></body></html>'
    );
    expect(target.querySelector('script')).toBeNull();
    expect(target.querySelector('style')).toBeNull();
    expect(target.querySelector('h1')?.style.margin).toBe('0px');
    expect(target.querySelector('p')?.style.fontWeight).toBe('bold');
    expect(target.body.textContent).toBe('BonjourTexte');
    expect(target.adoptedStyleSheets).toHaveLength(1);
  });
});
