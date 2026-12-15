/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Éditeur SQL CodeMirror 6 de UiCodeEditor : coloration, complétion des tables et colonnes, couleurs des jetons
 * du back-office ; chargé à la demande
 */
import { Compartment, EditorState, Prec } from '@codemirror/state';
import { EditorView, drawSelection, highlightActiveLine, keymap, lineNumbers, placeholder } from '@codemirror/view';
import { defaultKeymap, history, historyKeymap } from '@codemirror/commands';
import { HighlightStyle, bracketMatching, syntaxHighlighting } from '@codemirror/language';
import { acceptCompletion, autocompletion, closeBrackets, completionKeymap } from '@codemirror/autocomplete';
import { MySQL, PostgreSQL, sql } from '@codemirror/lang-sql';
import { tags } from '@lezer/highlight';
import type {
  CodeEditorDialect,
  CodeEditorHandle,
  CodeEditorOptions,
  CodeEditorTable,
} from '@/ts/Admin/Ui/Form/UiCodeEditor.type';

const theme = EditorView.theme({
  '&': {
    border: '1px solid var(--field)',
    borderRadius: '8px',
    background: 'var(--bg)',
    color: 'var(--fg)',
    fontSize: '13px',
  },
  '&.cm-focused': { outline: '2px solid var(--focus)', outlineOffset: '2px' },
  '&.is-invalid': { borderColor: 'var(--danger)' },
  '.cm-scroller': { fontFamily: 'var(--font-code)', lineHeight: '1.6', minHeight: '220px', maxHeight: '420px' },
  '.cm-content': { padding: '10px 0', caretColor: 'var(--fg)' },
  '.cm-line': { padding: '0 14px 0 8px' },
  '.cm-gutters': {
    background: 'var(--surface)',
    color: 'var(--fg-subtle)',
    border: '0',
    borderRight: '1px solid var(--line)',
    borderRadius: '8px 0 0 8px',
  },
  '.cm-activeLine': { background: 'color-mix(in srgb, var(--primary-soft) 45%, transparent)' },
  '.cm-selectionBackground, &.cm-focused .cm-selectionBackground': {
    background: 'color-mix(in srgb, var(--primary) 25%, transparent) !important',
  },
  '.cm-cursor': { borderLeftColor: 'var(--fg)' },
  '.cm-placeholder': { color: 'var(--fg-subtle)' },
  '.cm-matchingBracket': { background: 'var(--primary-soft)', color: 'var(--on-primary-soft)' },
  '.cm-tooltip': {
    border: '1px solid var(--line)',
    borderRadius: '10px',
    background: 'var(--bg)',
    boxShadow: 'var(--overlay-shadow)',
    overflow: 'hidden',
  },
  '.cm-tooltip.cm-tooltip-autocomplete > ul': {
    fontFamily: 'var(--font-code)',
    fontSize: '12.5px',
    maxHeight: '240px',
    padding: '4px',
  },
  '.cm-tooltip.cm-tooltip-autocomplete > ul > li': {
    display: 'flex',
    alignItems: 'baseline',
    gap: '6px',
    padding: '4px 8px',
    borderRadius: '6px',
    color: 'var(--fg)',
  },
  '.cm-tooltip-autocomplete ul li[aria-selected]': { background: 'var(--primary)', color: 'var(--on-primary)' },
  '.cm-completionDetail': {
    marginLeft: 'auto',
    paddingLeft: '12px',
    fontStyle: 'normal',
    fontFamily: 'var(--font)',
    fontSize: '11.5px',
  },
  '.cm-completionMatchedText': { textDecoration: 'none', fontWeight: '700' },
  '.cm-completionInfo': { display: 'none' },
});

/** Couleurs de texte vérifiées sur --bg par le test des contrastes */
const highlight = HighlightStyle.define([
  { tag: tags.keyword, color: 'var(--primary)', fontWeight: '600' },
  { tag: [tags.string, tags.special(tags.string)], color: 'var(--success)' },
  { tag: [tags.number, tags.bool, tags.null], color: 'var(--warning)' },
  { tag: tags.comment, color: 'var(--fg-subtle)', fontStyle: 'italic' },
  { tag: tags.operator, color: 'var(--fg-muted)' },
]);

/**
 * Langage SQL du dialecte, tables et colonnes proposées à la complétion
 * @param dialect
 * @param tables
 */
function language(dialect: CodeEditorDialect, tables: CodeEditorTable[]) {
  return sql({
    dialect: dialect === 'postgresql' ? PostgreSQL : MySQL,
    upperCaseKeywords: true,
    schema: Object.fromEntries(
      tables.map((table) => [
        table.name,
        table.columns.map((column) => ({ label: column.name, type: 'property', detail: column.type })),
      ])
    ),
  });
}

/**
 * Nonce de la page (script theme-init), exigé par la CSP pour les styles que l'éditeur injecte
 */
function pageNonce(): string {
  return document.querySelector<HTMLScriptElement>('script#theme-init')?.nonce ?? '';
}

/**
 * Monte l'éditeur dans parent
 * @param parent
 * @param options
 */
export function createSqlCodeEditor(parent: HTMLElement, options: CodeEditorOptions): CodeEditorHandle {
  const languageSlot = new Compartment();
  const attributesSlot = new Compartment();
  const attributesOf = (attributes: Record<string, string>) =>
    EditorView.contentAttributes.of({ spellcheck: 'false', autocapitalize: 'off', ...attributes });
  // Vrai pendant un remplacement venu du modèle, qui n'est pas une saisie
  let syncing = false;
  const run = (): boolean => {
    options.onRun();
    return true;
  };

  const view = new EditorView({
    parent,
    state: EditorState.create({
      doc: options.doc,
      extensions: [
        lineNumbers(),
        highlightActiveLine(),
        drawSelection(),
        history(),
        bracketMatching(),
        closeBrackets(),
        languageSlot.of(language(options.dialect, options.tables)),
        autocompletion({ icons: false, activateOnTyping: true }),
        syntaxHighlighting(highlight),
        theme,
        attributesSlot.of(attributesOf(options.attributes)),
        placeholder(options.placeholder),
        EditorView.lineWrapping,
        EditorView.cspNonce.of(pageNonce()),
        Prec.highest(
          keymap.of([
            { key: 'Mod-Enter', run },
            { key: 'Ctrl-Enter', run },
            { key: 'Tab', run: acceptCompletion },
          ])
        ),
        keymap.of([...completionKeymap, ...defaultKeymap, ...historyKeymap]),
        EditorView.updateListener.of((update) => {
          if (update.docChanged && !syncing) options.onChange(update.state.doc.toString());
        }),
      ],
    }),
  });

  return {
    setDoc(value: string): void {
      if (value === view.state.doc.toString()) return;
      syncing = true;
      try {
        view.dispatch({ changes: { from: 0, to: view.state.doc.length, insert: value } });
      } finally {
        syncing = false;
      }
    },
    insert(text: string): void {
      const { from, to } = view.state.selection.main;
      const before = view.state.sliceDoc(Math.max(0, from - 1), from);
      const inserted = (before !== '' && !/[\s(,.]/.test(before) ? ' ' : '') + text;
      view.dispatch({
        changes: { from, to, insert: inserted },
        selection: { anchor: from + inserted.length },
        scrollIntoView: true,
      });
      view.focus();
    },
    setTables(dialect: CodeEditorDialect, tables: CodeEditorTable[]): void {
      view.dispatch({ effects: languageSlot.reconfigure(language(dialect, tables)) });
    },
    setAttributes(attributes: Record<string, string>): void {
      view.dispatch({ effects: attributesSlot.reconfigure(attributesOf(attributes)) });
      view.dom.classList.toggle('is-invalid', attributes['aria-invalid'] === 'true');
    },
    focus(): void {
      view.focus();
    },
    destroy(): void {
      view.destroy();
    },
  };
}
