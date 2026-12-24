/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Types de UiCodeEditor : tables proposées à la complétion et éditeur monté
 */

/** Dialecte SQL de la coloration et des mots-clés proposés */
export type CodeEditorDialect = 'mysql' | 'postgresql';

/** Table proposée à la complétion, avec ses colonnes */
export interface CodeEditorTable {
  name: string;
  columns: { name: string; type: string }[];
}

export interface CodeEditorOptions {
  doc: string;
  dialect: CodeEditorDialect;
  tables: CodeEditorTable[];
  placeholder: string;
  /** Attributs de la zone éditable (aria-labelledby, aria-describedby, id…) */
  attributes: Record<string, string>;
  onChange: (value: string) => void;
  /** Ctrl+Entrée ou Cmd+Entrée */
  onRun: () => void;
}

/** Éditeur monté, piloté par UiCodeEditor */
export interface CodeEditorHandle {
  setDoc(value: string): void;
  /** Insère le texte au curseur, précédé d'une espace quand il suit un mot */
  insert(text: string): void;
  setTables(dialect: CodeEditorDialect, tables: CodeEditorTable[]): void;
  setAttributes(attributes: Record<string, string>): void;
  focus(): void;
  destroy(): void;
}
