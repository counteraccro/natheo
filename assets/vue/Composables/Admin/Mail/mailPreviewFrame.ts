/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écriture d'un email dans une iframe sandbox sans script : styles en ligne et balises <style> passés par le CSSOM,
 * que la CSP du back-office (héritée par l'iframe) laisse appliquer
 */

/**
 * Remplace le document de l'iframe par l'email
 * @param frame iframe sandbox="allow-same-origin", sans allow-scripts
 * @param html document HTML complet de l'email
 */
export function writeMailPreview(frame: HTMLIFrameElement, html: string): void {
  const target = frame.contentDocument;
  const view = frame.contentWindow as (Window & typeof globalThis) | null;
  if (target === null || view === null) return;

  const source = new DOMParser().parseFromString(html, 'text/html');
  source.querySelectorAll('script, iframe, object, embed, link').forEach((element) => element.remove());

  const sheets = Array.from(source.querySelectorAll('style')).map((style) => {
    const sheet = new view.CSSStyleSheet();
    sheet.replaceSync(style.textContent ?? '');
    style.remove();
    return sheet;
  });
  const styled = Array.from(source.querySelectorAll<HTMLElement>('[style]')).map((element) => {
    const css = element.getAttribute('style') ?? '';
    element.removeAttribute('style');
    return [element, css] as const;
  });

  target.documentElement.lang = source.documentElement.lang;
  target.documentElement.replaceChildren(target.importNode(source.head, true), target.importNode(source.body, true));
  target.adoptedStyleSheets = sheets;
  // Les éléments importés gardent l'ordre du document source
  const imported = Array.from(target.querySelectorAll<HTMLElement>('*'));
  const original = Array.from(source.querySelectorAll<HTMLElement>('*'));
  styled.forEach(([element, css]) => {
    const copy = imported[original.indexOf(element)];
    if (copy) copy.style.cssText = css;
  });
}
