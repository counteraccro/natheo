/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Blocs du tableau de bord déclarés par les modules (module.ts) et cadre d'un bloc rendu par le thème
 */
import type { RouteLocationRaw } from 'vue-router';
import type { AdminBootstrap } from '@/ts/Admin/App/AdminBootstrap.type';
import type { AdminCan } from '@/vue/Composables/Admin/useCan';
import type { AdminMenu } from '@/vue/Composables/Admin/useAdminMenu';
import type { ThemeComponent } from '@/ts/Admin/Theme/AdminTheme.type';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';

/** Largeur d'un bloc sur la grille */
export type DashboardBlockSize = 'full' | 'half';

/** Données lues par la règle d'affichage d'un bloc */
export interface DashboardBlockContext {
  bootstrap: AdminBootstrap;
  can: AdminCan;
  /** Modules visibles de l'utilisateur */
  menu: Pick<AdminMenu, 'isModuleVisible'>;
}

export interface DashboardBlockDefinition {
  /** Identifiant unique sur le tableau de bord (page_last) */
  id: string;
  /** Contenu du bloc, reçoit DashboardBlockProps */
  component: ThemeComponent;
  /** Opération d'API sans laquelle le bloc est masqué */
  operation?: string;
  /** Règle en plus de l'opération (rôle, option du site) */
  visible?: (context: DashboardBlockContext) => boolean;
  /** Ordre sur le tableau de bord, croissant */
  position: number;
  size: DashboardBlockSize;
}

/** Bloc d'un module visible, prêt à afficher */
export interface DashboardBlock extends DashboardBlockDefinition {
  /** Module qui déclare le bloc */
  module: string;
  /** Domaines de traduction du module, chargés avant le bloc */
  domains: string[];
}

/** Props du composant d'un bloc */
export interface DashboardBlockProps {
  block: DashboardBlock;
}

export type DashboardBlockTone = 'warning' | 'success';

/** Lien du cadre vers la liste du bloc */
export interface DashboardBlockMore {
  label: string;
  to: RouteLocationRaw;
}

/** Props du cadre d'un bloc, rendu par le thème ; le contenu arrive dans son slot par défaut, l'état à droite du titre
 * (avancement) dans son slot aside, à la place du lien */
export interface DashboardBlockFrameProps {
  block: DashboardBlock;
  title: string;
  /** Icône de l'en-tête */
  icon?: IconName;
  /** Nombre affiché après le titre */
  count?: number;
  more?: DashboardBlockMore;
  /** Sans en-tête : le titre nomme seulement la région */
  bare?: boolean;
  /** Teinte d'un bloc qui demande une action ou annonce une réussite */
  tone?: DashboardBlockTone;
}

/** État du tableau de bord donné au rendu du thème */
export interface DashboardScreenState {
  title: string;
  description: string;
  icon: IconName;
  blocks: DashboardBlock[];
}
