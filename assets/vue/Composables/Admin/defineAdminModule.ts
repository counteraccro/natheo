/**
 * @author Gourdon Aymeric
 * @version 1.6
 * Déclaration des écrans d'un module dans l'application du back-office (module.ts du dossier du module)
 */
import type { RouteRecordRaw } from 'vue-router';
import type { CollectionScreenDescriptor } from '@/ts/Admin/Screen/CollectionScreen.type';
import type { FormScreenDescriptor } from '@/ts/Admin/Screen/FormScreen.type';
import type { ScreenItem } from '@/ts/Admin/Screen/Screen.type';
import type { DashboardBlockDefinition } from '@/ts/Admin/Dashboard/DashboardBlock.type';
import type { AdminMenu } from '@/vue/Composables/Admin/useAdminMenu';
import { onResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';

declare module 'vue-router' {
  interface RouteMeta {
    /** Identifiant du module de l'écran : page introuvable s'il n'est pas visible */
    module?: string;
    /** Domaines de traduction chargés avant l'affichage */
    domains?: string[];
    /** Noms des routes du fil d'Ariane, de la racine à la page, lus par le menu */
    breadcrumb?: string[];
    /** Route de la liste dont l'écran fait partie (la liste elle-même, ou le retour d'un formulaire) */
    screenGroup?: string;
    /** Opération d'API sans laquelle l'écran est introuvable */
    operation?: string;
    /** Écran qui occupe tout l'établi (liste et volet) dans un thème qui en a un */
    bench?: boolean;
    /** Formulaire de l'écran, lu par le journal des actions pour nommer les champs modifiés */
    form?: FormScreenDescriptor;
    /** Libellés des champs écrits par les écrans propres du module, posés depuis sa définition */
    changes?: Record<string, string>;
  }
}

export interface AdminModuleDefinition {
  /** Identifiant du module dans le registre (AdminModule::id), ou de l'outil de dev */
  id: string;
  /** Outil de dev hors registre : déclaré seulement quand le démarrage contient debug (APP_ENV=dev) */
  debug?: boolean;
  /** Domaines de traduction de ses écrans */
  domains?: string[];
  /** Ressources dont une écriture change les badges du menu (/admin/comments), relus après elle */
  badges?: string[];
  /** Blocs du module sur le tableau de bord */
  dashboard?: DashboardBlockDefinition[];
  /**
   * Clé de traduction du libellé de chaque champ écrit par un écran propre du module, nommé comme dans le journal
   * des actions (translations.<champ> pour un champ traduit)
   */
  changes?: Record<string, string>;
  routes: RouteRecordRaw[];
}

/**
 * Déclare un module, avec typage
 * @param definition
 */
export function defineAdminModule(definition: AdminModuleDefinition): AdminModuleDefinition {
  return definition;
}

/** Composant socle des écrans décrits par des données, rendus par le thème actif */
const adminScreen = () => import('@admin/App/AdminScreen.vue');

/**
 * Route d'un écran de liste décrit par des données
 * @param path
 * @param name
 * @param descriptor
 * @param breadcrumb noms des routes du fil d'Ariane
 */
export function collectionRoute<T extends ScreenItem>(
  path: string,
  name: string,
  descriptor: CollectionScreenDescriptor<T>,
  breadcrumb: string[] = [name]
): RouteRecordRaw {
  return {
    path,
    name,
    component: adminScreen,
    props: { kind: 'collection', descriptor },
    meta: { breadcrumb, screenGroup: name, operation: descriptor.read.operation },
  };
}

/**
 * Route d'un écran de formulaire décrit par des données, création sans paramètre id (opération create, read sinon)
 * @param path
 * @param name
 * @param descriptor
 * @param breadcrumb noms des routes du fil d'Ariane
 */
export function formRoute<T extends ScreenItem>(
  path: string,
  name: string,
  descriptor: FormScreenDescriptor<T>,
  breadcrumb: string[] = [name]
): RouteRecordRaw {
  const creation = !path.includes(':id');
  if (creation && descriptor.create === undefined) {
    throw new Error(`Opération de création absente de l'écran de la route « ${name} »`);
  }
  return {
    path,
    name,
    component: adminScreen,
    props: (route) => ({
      kind: 'form',
      descriptor,
      id: typeof route.params.id === 'string' ? route.params.id : null,
    }),
    meta: {
      breadcrumb,
      screenGroup: descriptor.back,
      operation: creation ? descriptor.create?.operation : descriptor.read.operation,
      form: descriptor as unknown as FormScreenDescriptor,
    },
  };
}

/**
 * Recharge le menu, et ses badges, après l'écriture d'une ressource déclarée par badges
 * @param modules
 * @param menu
 * @return arrêt de l'écoute
 */
export function reloadMenuBadges(modules: AdminModuleDefinition[], menu: Pick<AdminMenu, 'reload'>): () => void {
  const resources = [...new Set(modules.flatMap((module) => module.badges ?? []))];
  const stops = resources.map((resource) => onResourceChange(resource, () => void menu.reload()));
  return () => stops.forEach((stop) => stop());
}

/**
 * Modules du back-office et de assets/overwrite/ : un module de surcharge remplace celui du même identifiant
 * @param core modules du back-office
 * @param overwrites modules de surcharge
 */
export function mergeModules(
  core: AdminModuleDefinition[],
  overwrites: AdminModuleDefinition[]
): AdminModuleDefinition[] {
  const ids = new Set(overwrites.map((definition) => definition.id));
  return [...core.filter((definition) => !ids.has(definition.id)), ...overwrites];
}

/**
 * Routes des modules, chacune marquée de son module et de ses domaines ; outils de dev écartés hors dev
 * @param definitions
 * @param debug environnement dev
 */
export function routesOf(definitions: AdminModuleDefinition[], debug: boolean): RouteRecordRaw[] {
  return definitions.flatMap((definition) =>
    definition.debug && !debug
      ? []
      : definition.routes.map((route) => ({
          ...route,
          meta: {
            ...route.meta,
            module: definition.debug ? undefined : definition.id,
            domains: [...(definition.domains ?? []), ...(route.meta?.domains ?? [])],
            changes: definition.changes,
          },
        }))
  );
}
