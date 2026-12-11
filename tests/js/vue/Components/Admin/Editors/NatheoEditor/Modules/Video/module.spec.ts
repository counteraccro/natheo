import { describe, expect, it } from 'vitest';
import { NodeSelection } from '@tiptap/pm/state';
import { command, coreEditor, rewrite } from '@tests/vue/Components/Admin/Editors/NatheoEditor/Modules/support';
import { markdownOf } from '@/vue/Composables/Admin/Editor/NatheoEditor/useNatheoEditor';
import { natheoEditorModules } from '@/vue/Composables/Admin/Editor/NatheoEditor/natheoEditorModules';
import type { Editor } from '@tiptap/core';

/**
 * Types des nœuds en ligne du premier paragraphe
 * @param editor
 */
const inlineTypes = (editor: Editor): string[] => {
  const types: string[] = [];
  editor.state.doc.firstChild?.forEach((node) => types.push(node.type.name));
  return types;
};

/**
 * Sélectionne la première vidéo du document
 * @param editor
 */
const selectVideo = (editor: Editor): void => {
  let position = -1;
  editor.state.doc.descendants((node, pos) => {
    if (position < 0 && node.type.name === 'video') position = pos;
  });
  editor.view.dispatch(editor.state.tr.setSelection(NodeSelection.create(editor.state.doc, position)));
};

describe('module vidéo', () => {
  it('reconnaît la vidéo à son adresse et laisse les autres images au module image', () => {
    expect(inlineTypes(coreEditor('![Visite](/assets/medias/visite.mp4)'))).toEqual(['video']);
    expect(inlineTypes(coreEditor('![Démo](https://youtu.be/dQw4w9WgXcQ) et ![a](/a.png)'))).toEqual([
      'video',
      'text',
      'image',
    ]);
    expect(inlineTypes(coreEditor('![Autre](https://vimeo.com/123)'))).toEqual(['image']);
  });

  it('passe avant le tokenizer de l’image, attributs compris', () => {
    const editor = coreEditor('![Visite](/v.mp4){.image-small}');
    expect(inlineTypes(editor)).toEqual(['video']);
    expect(editor.state.doc.firstChild?.firstChild?.attrs).toMatchObject({ src: '/v.mp4', layout: '{.image-small}' });
  });

  it('réécrit la vidéo telle qu’elle a été lue', () => {
    for (const markdown of [
      '![Visite du back-office](/assets/medias/visite.mp4)',
      'Avant ![Présentation](https://www.youtube.com/watch?v=dQw4w9WgXcQ "Titre") après',
      '![a \\[b\\]](https://www.dailymotion.com/video/x8abcd1)',
      '![Visite](/v.webm){.image-small .image-right}',
    ]) {
      expect(rewrite(markdown)).toBe(markdown);
    }
  });

  it('ouvre la fenêtre pour insérer ou modifier, retire la vidéo sélectionnée', () => {
    expect(command('video').run).toBeUndefined();
    const edit = command('videoEdit');
    expect([edit.run, edit.shortcut, edit.doubleClick]).toEqual([undefined, 'Enter', 'video']);

    const editor = coreEditor('Texte ![Démo](https://dai.ly/x8abcd1)');
    const remove = command('videoRemove');
    expect([edit.visible?.(editor), remove.visible?.(editor)]).toEqual([false, false]);
    selectVideo(editor);
    expect([edit.visible?.(editor), remove.visible?.(editor)]).toEqual([true, true]);
    remove.run?.(editor);
    expect(markdownOf(editor, natheoEditorModules())).toBe('Texte ');
  });

  it('reste une image sans le module vidéo, même après un éditeur qui l’a', () => {
    const editor = coreEditor('![Visite](/v.mp4)', { preset: ['image'] });
    expect(inlineTypes(editor)).toEqual(['image']);
  });
});
