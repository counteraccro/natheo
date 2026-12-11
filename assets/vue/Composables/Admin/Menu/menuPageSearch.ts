/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Résultat de la recherche d'une page du site affiché par le module Menus
 */
import { pagePath, pageStatusBadge } from '@/vue/Composables/Admin/Menu/menuPageStatus';
import type { ComboboxOption } from '@/ts/Admin/Ui/Form/UiCombobox.type';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';

/**
 * Résultat de la recherche : titre, adresse dans la langue et statut
 * @param t
 * @param locale
 * @param page
 */
export function pageOption(t: Translator['t'], locale: string, page: AdminPage): ComboboxOption<number> {
  const slug = page.translations.find((translation) => translation.locale === locale)?.slug ?? '';
  return {
    value: page.id,
    label: page.title,
    description: pagePath(locale, page.category, slug),
    badge: pageStatusBadge(t, page),
  };
}
