import { describe, expect, it } from 'vitest';
import { highlightParts } from '@/vue/Composables/Admin/Ui/highlightParts';

describe('highlightParts', () => {
  it('marque chaque occurrence sans tenir compte de la casse ni des accents', () => {
    expect(highlightParts("L'Été et l'été", 'ete')).toEqual([
      { text: "L'", match: false },
      { text: 'Été', match: true },
      { text: " et l'", match: false },
      { text: 'été', match: true },
    ]);
  });

  it('garde les caractères décomposés du texte', () => {
    const text = 'café noir';
    expect(highlightParts(text, 'CAFÉ')).toEqual([
      { text: 'café', match: true },
      { text: ' noir', match: false },
    ]);
  });

  it('rend le texte entier sans terme ni occurrence', () => {
    expect(highlightParts('Bonjour', '  ')).toEqual([{ text: 'Bonjour', match: false }]);
    expect(highlightParts('Bonjour', 'nuit')).toEqual([{ text: 'Bonjour', match: false }]);
    expect(highlightParts('', 'nuit')).toEqual([]);
  });

  it('prend les jokers à la lettre', () => {
    expect(highlightParts('100% (a.b)', '% (a.')).toEqual([
      { text: '100', match: false },
      { text: '% (a.', match: true },
      { text: 'b)', match: false },
    ]);
  });
});
