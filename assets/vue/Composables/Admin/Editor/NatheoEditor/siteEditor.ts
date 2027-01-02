/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Natheo-Editor posé dans une page du site : texte toujours au style du thème, rendu propre au thème possible
 */
import type { Component, InjectionKey } from 'vue';

export interface SiteEditor {
  /** Identifiant du thème (natheo_horizon), posé en data-front-theme sur le texte */
  theme: string;
  /** Classe du texte des blocs (nh-prose) */
  textClass: string;
  /** Rendu du thème, qui reçoit NatheoEditorRenderProps ; celui de Natheo-Studio sinon */
  render?: Component;
}

export const SITE_EDITOR: InjectionKey<SiteEditor> = Symbol('natheo.editor.site');
