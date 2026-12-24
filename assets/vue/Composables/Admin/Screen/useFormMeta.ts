/**
 * @author Gourdon Aymeric
 * @version 1.3
 * Informations d'un élément affichées par les écrans de formulaire : auteur, pages, dates et informations du module
 */
import { computed, type ComputedRef } from 'vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { formatDateTime, formatRelative } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { ScreenAuthor, ScreenItem } from '@/ts/Admin/Screen/Screen.type';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';

export interface FormMetaItem {
  name: string;
  label: string;
  value: string;
  /** Date complète au survol */
  title?: string;
  /** Lien de la valeur */
  href?: string;
}

/**
 * Auteur d'un élément, ou mention d'un utilisateur supprimé
 * @param t traduction de l'interface
 * @param author auteur de l'élément
 */
export function metaAuthor(t: Translator['t'], author: ScreenAuthor | null | undefined): FormMetaItem {
  return {
    name: 'author',
    label: t('admin_app.screen.meta_author'),
    value: author?.login ?? t('admin_app.screen.author_deleted'),
  };
}

/**
 * Date relative d'un élément, date complète au survol, « — » sans date
 * @param name nom de l'information
 * @param label libellé traduit
 * @param iso date ISO 8601
 * @param locale langue de l'interface
 */
export function metaDate(name: string, label: string, iso: string | null | undefined, locale: string): FormMetaItem {
  return {
    name,
    label,
    value: formatRelative(iso, locale) || '—',
    title: iso ? formatDateTime(iso, locale) : undefined,
  };
}

/**
 * Informations déclarées par meta dans la description du formulaire
 * @param screen
 */
export function useFormMeta<T extends ScreenItem>(screen: FormScreenState<T>): ComputedRef<FormMetaItem[]> {
  const { t, bootstrap } = useAdminContext();
  const descriptor = screen.descriptor;
  const row = computed(() => (screen.resource.data.value ?? {}) as Record<string, unknown>);
  return computed(() => {
    const item = row.value;
    return (descriptor.meta ?? []).map((name): FormMetaItem => {
      if (typeof name === 'object') {
        const element = screen.resource.data.value as T;
        const value = name.value(element);
        const empty = name.empty ? t(name.empty) : '—';
        return {
          name: name.name,
          label: t(name.label),
          value:
            (name.date ? formatRelative(value, bootstrap.locale) : name.translate && value ? t(value) : value) || empty,
          title: name.date && value ? formatDateTime(value, bootstrap.locale) : undefined,
          href: (value && name.href?.(element)) || undefined,
        };
      }
      if (name === 'author') return metaAuthor(t, item.author as ScreenAuthor | null | undefined);
      if (name === 'pageCount') {
        return { name, label: t('admin_app.screen.meta_page_count'), value: String(item.pageCount ?? 0) };
      }
      const label =
        name === 'createdAt' ? t('admin_app.screen.meta_created_at') : t('admin_app.screen.meta_updated_at');
      return metaDate(name, label, item[name] as string | null | undefined, bootstrap.locale);
    });
  });
}
