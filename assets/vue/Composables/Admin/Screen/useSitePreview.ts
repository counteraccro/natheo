/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Échange avec l'iframe d'un aperçu au rendu du thème du site : données et mode sombre envoyés, hauteur reçue
 */
import { computed, onBeforeUnmount, onMounted, ref, watch, type Ref } from 'vue';
import { postPreviewMessage, readPreviewMessage } from '@/vue/Composables/Global/previewMessage';

export interface SitePreviewOptions {
  /** Iframe affichée */
  frame: () => HTMLIFrameElement | null | undefined;
  /** Données de l'aperçu, au format de l'API du site */
  data: () => unknown;
  /** Langue affichée : l'iframe se recharge à chaque changement */
  locale: Ref<string>;
  /** Hauteur minimale du cadre, avant la première mesure envoyée par l'aperçu */
  minHeight: number;
}

export interface SitePreview {
  dark: Ref<boolean>;
  height: Ref<number>;
}

export function useSitePreview({ frame, data, locale, minHeight }: SitePreviewOptions): SitePreview {
  const dark = ref(false);
  const height = ref(minHeight);
  const ready = ref(false);

  // Copie simple : un objet réactif ne passe pas par postMessage
  const content = computed(() => JSON.parse(JSON.stringify(data())) as unknown);

  const send = (): void => {
    if (!ready.value) return;
    postPreviewMessage(frame()?.contentWindow, { type: 'data', data: content.value });
    postPreviewMessage(frame()?.contentWindow, { type: 'scheme', dark: dark.value });
  };

  const onMessage = (event: MessageEvent): void => {
    const message = readPreviewMessage(event, frame()?.contentWindow);
    if (message?.type === 'ready') {
      ready.value = true;
      send();
    } else if (message?.type === 'height') {
      height.value = Math.max(minHeight, message.height);
    } else if (message?.type === 'scheme') {
      dark.value = message.dark;
    }
  };

  watch([content, dark], send);
  watch(locale, () => {
    ready.value = false;
    height.value = minHeight;
  });
  onMounted(() => window.addEventListener('message', onMessage));
  onBeforeUnmount(() => window.removeEventListener('message', onMessage));

  return { dark, height };
}
