/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Élément qui reçoit les infobulles et les menus du design system : body, ou le conteneur fourni par le site public
 */
import { inject, type InjectionKey } from 'vue';

export const OVERLAY_TARGET: InjectionKey<HTMLElement> = Symbol('natheo.ui.overlay_target');

export function useOverlayTarget(): HTMLElement | 'body' {
  return inject(OVERLAY_TARGET, null) ?? 'body';
}
