import { afterEach, describe, expect, it, vi } from 'vitest';
import { createSqlCodeEditor } from '@/vue/Composables/Admin/Ui/sqlCodeEditor';
import type { CodeEditorHandle } from '@/ts/Admin/Ui/Form/UiCodeEditor.type';

let editor: CodeEditorHandle | null = null;

function mount(doc = '') {
  const parent = document.createElement('div');
  document.body.append(parent);
  const options = {
    doc,
    dialect: 'mysql' as const,
    tables: [{ name: 'page', columns: [{ name: 'id', type: 'integer' }] }],
    placeholder: 'SELECT …',
    attributes: { 'aria-labelledby': 'query-label' },
    onChange: vi.fn(),
    onRun: vi.fn(),
  };
  editor = createSqlCodeEditor(parent, options);
  return { parent, options, content: parent.querySelector<HTMLElement>('.cm-content')! };
}

describe('createSqlCodeEditor', () => {
  afterEach(() => {
    editor?.destroy();
    editor = null;
    document.body.innerHTML = '';
  });

  it('affiche la requête et pose les attributs de la zone éditable', () => {
    const { content } = mount('SELECT 1');
    expect(content.textContent).toBe('SELECT 1');
    expect(content.getAttribute('aria-labelledby')).toBe('query-label');
  });

  it('remplace le texte sans le signaler comme une saisie', () => {
    const { content, options } = mount('SELECT 1');
    editor!.setDoc('SELECT 2');
    expect(content.textContent).toBe('SELECT 2');
    expect(options.onChange).not.toHaveBeenCalled();
  });

  it('insère un nom au curseur, séparé du mot précédent', () => {
    const { options } = mount();
    vi.spyOn(HTMLElement.prototype, 'focus').mockImplementation(() => undefined);
    editor!.insert('SELECT *');
    editor!.insert('FROM');
    editor!.insert('(');
    editor!.insert('page');
    expect(options.onChange).toHaveBeenLastCalledWith('SELECT * FROM (page');
  });

  it('met à jour les attributs', () => {
    const { content } = mount();
    editor!.setAttributes({ 'aria-describedby': 'query-help' });
    expect(content.getAttribute('aria-describedby')).toBe('query-help');
  });
});
