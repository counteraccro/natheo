/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Taille et alignement d'une image de Natheo-Editor, écrits en classes league/commonmark : {.image-medium .image-right}
 */
import type {
  NatheoEditorImageAlign,
  NatheoEditorImageLayout,
  NatheoEditorImageSize,
} from '@/ts/Admin/Editor/NatheoEditor/NatheoEditorImage.type';

/** Largeur de chaque taille, en pourcentage de la colonne du texte */
export const IMAGE_SIZE_WIDTHS: Record<NatheoEditorImageSize, number> = {
  small: 25,
  medium: 50,
  large: 75,
  full: 100,
};

export const IMAGE_SIZES = Object.keys(IMAGE_SIZE_WIDTHS) as NatheoEditorImageSize[];

export const IMAGE_ALIGNS: NatheoEditorImageAlign[] = ['left', 'center', 'right'];

/** Attributs collés à l'image, une ou deux classes */
const LAYOUT = /^\{\s*\.image-([a-z]+)(?:\s+\.image-([a-z]+))?\s*\}/;

const isSize = (value: string): value is NatheoEditorImageSize => IMAGE_SIZES.includes(value as NatheoEditorImageSize);
const isAlign = (value: string): value is NatheoEditorImageAlign =>
  IMAGE_ALIGNS.includes(value as NatheoEditorImageAlign);

/**
 * Taille et alignement lus en tête de src, dans n'importe quel ordre
 * @param src texte qui suit l'image
 * @return null si les attributs contiennent autre chose qu'une taille et un alignement
 */
export function readImageLayout(src: string): (NatheoEditorImageLayout & { raw: string }) | null {
  const match = LAYOUT.exec(src);
  if (match === null) return null;
  const layout: NatheoEditorImageLayout = { size: null, align: null };
  for (const name of match.slice(1).filter((value) => value !== undefined)) {
    if (isSize(name) && layout.size === null) layout.size = name;
    else if (isAlign(name) && layout.align === null) layout.align = name;
    else return null;
  }
  return { ...layout, raw: match[0] };
}

/**
 * Classes d'une image, taille puis alignement
 * @param layout
 */
export function imageLayoutClasses(layout: Partial<NatheoEditorImageLayout>): string[] {
  return [layout.size, layout.align].filter((value) => value != null).map((value) => `image-${value}`);
}

/**
 * Attributs Markdown d'une image, vides sans taille ni alignement
 * @param layout
 */
export function writeImageLayout(layout: Partial<NatheoEditorImageLayout>): string {
  const classes = imageLayoutClasses(layout);
  return classes.length ? `{${classes.map((name) => `.${name}`).join(' ')}}` : '';
}

/**
 * Taille la plus proche d'une largeur
 * @param percent largeur en pourcentage de la colonne
 */
export function nearestImageSize(percent: number): NatheoEditorImageSize {
  return IMAGE_SIZES.reduce((best, size) =>
    Math.abs(IMAGE_SIZE_WIDTHS[size] - percent) < Math.abs(IMAGE_SIZE_WIDTHS[best] - percent) ? size : best
  );
}

/**
 * Taille ou alignement lu dans les classes d'une image collée
 * @param element
 * @param values valeurs possibles
 */
export function layoutFromClass<T extends string>(element: HTMLElement, values: T[]): T | null {
  return values.find((value) => element.classList.contains(`image-${value}`)) ?? null;
}
