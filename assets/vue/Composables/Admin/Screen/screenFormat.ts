/**
 * @author Gourdon Aymeric
 * @version 1.3
 * Formats des écrans du back-office : date, date et heure, date relative, jour local, poids, nom d'une langue,
 * paramètres des textes
 */

const SIZE_UNITS = ['byte', 'kilobyte', 'megabyte', 'gigabyte'] as const;

const UNITS: [Intl.RelativeTimeFormatUnit, number][] = [
  ['year', 31_536_000],
  ['month', 2_592_000],
  ['week', 604_800],
  ['day', 86_400],
  ['hour', 3_600],
  ['minute', 60],
];

/**
 * Date longue (21 novembre 2026)
 * @param iso date ISO 8601
 * @param locale langue de l'interface
 */
export function formatDate(iso: string | null | undefined, locale: string): string {
  if (!iso) return '';
  return new Intl.DateTimeFormat(locale, { dateStyle: 'long' }).format(new Date(iso));
}

/**
 * Date et heure courtes (21 nov. 2026, 10:40)
 * @param iso date ISO 8601
 * @param locale langue de l'interface
 */
export function formatDateTime(iso: string | null | undefined, locale: string): string {
  if (!iso) return '';
  return new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso));
}

/**
 * Date relative (il y a 3 jours)
 * @param iso date ISO 8601
 * @param locale langue de l'interface
 * @param now instant de référence, en millisecondes
 */
export function formatRelative(iso: string | null | undefined, locale: string, now: number = Date.now()): string {
  if (!iso) return '';
  const seconds = Math.round((new Date(iso).getTime() - now) / 1000);
  const format = new Intl.RelativeTimeFormat(locale, { numeric: 'auto' });
  const [unit, size] = UNITS.find(([, length]) => Math.abs(seconds) >= length) ?? ['second', 1];
  return format.format(Math.round(seconds / size), unit);
}

/**
 * Jour local AAAA-MM-JJ, décalé de offset jours
 * @param date
 * @param offset nombre de jours ajoutés, -1 pour la veille
 */
export function dayOf(date: Date, offset: number = 0): string {
  const day = new Date(date.getFullYear(), date.getMonth(), date.getDate() + offset);
  return [day.getFullYear(), day.getMonth() + 1, day.getDate()].map((part) => String(part).padStart(2, '0')).join('-');
}

/**
 * Poids lisible dans la langue de l'interface (12 ko, 1,4 Mo)
 * @param bytes
 * @param locale
 */
export function formatSize(bytes: number, locale: string): string {
  let value = Math.max(0, bytes);
  let unit = 0;
  while (value >= 1024 && unit < SIZE_UNITS.length - 1) {
    value /= 1024;
    unit++;
  }
  return new Intl.NumberFormat(locale, {
    style: 'unit',
    unit: SIZE_UNITS[unit],
    unitDisplay: 'short',
    maximumFractionDigits: unit >= 2 ? 1 : 0,
  }).format(value);
}

/**
 * Nom d'une langue dans la langue de l'interface, initiale en majuscule (fr → Français)
 * @param code
 * @param locale langue de l'interface
 */
export function localeName(code: string, locale: string): string {
  const name = new Intl.DisplayNames([locale], { type: 'language' }).of(code) ?? code;
  return name.charAt(0).toLocaleUpperCase(locale) + name.slice(1);
}

/**
 * Paramètres donnés aux textes des écrans : options du site de valeur simple (userDeletion…), null écrit none
 * @param options options du bootstrap
 */
export function screenMessageParams(options: object): Record<string, string> {
  return Object.fromEntries(
    Object.entries(options)
      .filter(([, value]) => value === null || ['string', 'number', 'boolean'].includes(typeof value))
      .map(([key, value]) => [key, value === null ? 'none' : String(value)])
  );
}
