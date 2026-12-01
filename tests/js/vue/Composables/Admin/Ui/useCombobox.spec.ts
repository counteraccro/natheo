import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { effectScope } from 'vue';
import { useCombobox } from '@/vue/Composables/Admin/Ui/useCombobox';
import type { ComboboxOption, ComboboxSearch } from '@/ts/Admin/Ui/Form/UiCombobox.type';

const OPTIONS: ComboboxOption<number>[] = [
  { value: 1, label: 'Accueil' },
  { value: 2, label: 'Archivée', disabled: true },
  { value: 3, label: 'Contact' },
];

function setup(search: ComboboxSearch<number>) {
  const onSelect = vi.fn();
  const scope = effectScope();
  const box = scope.run(() => useCombobox<number>(() => search, onSelect, 100))!;
  return { box, onSelect, scope };
}

beforeEach(() => vi.useFakeTimers());
afterEach(() => vi.useRealTimers());

describe('useCombobox', () => {
  it('cherche le terme saisi après le délai, sans espaces autour, et active le premier résultat', async () => {
    const search = vi.fn().mockResolvedValue(OPTIONS);
    const { box } = setup(search);
    box.input(' acc');
    box.input(' accu ');
    expect(box.open.value).toBe(true);
    expect(box.loading.value).toBe(true);
    expect(search).not.toHaveBeenCalled();

    await vi.advanceTimersByTimeAsync(100);
    expect(search).toHaveBeenCalledOnce();
    expect(search.mock.calls[0][0]).toBe('accu');
    expect(box.loading.value).toBe(false);
    expect(box.options.value).toEqual(OPTIONS);
    expect(box.active.value).toBe(0);
  });

  it('abandonne la recherche dépassée et ignore sa réponse', async () => {
    let resolveFirst: (options: ComboboxOption<number>[]) => void = () => undefined;
    const signals: AbortSignal[] = [];
    const search = vi.fn((term: string, signal: AbortSignal) => {
      signals.push(signal);
      return term === 'a'
        ? new Promise<ComboboxOption<number>[]>((resolve) => (resolveFirst = resolve))
        : Promise.resolve([OPTIONS[2]]);
    });
    const { box } = setup(search);
    box.input('a');
    await vi.advanceTimersByTimeAsync(100);
    box.input('c');
    await vi.advanceTimersByTimeAsync(100);
    resolveFirst(OPTIONS);
    await vi.runAllTimersAsync();
    expect(signals[0].aborted).toBe(true);
    expect(box.options.value).toEqual([OPTIONS[2]]);
    expect(box.loading.value).toBe(false);
  });

  it('signale l’échec de la recherche', async () => {
    const { box } = setup(vi.fn().mockRejectedValue(new Error('500')));
    box.show();
    await vi.runAllTimersAsync();
    expect(box.failed.value).toBe(true);
    expect(box.options.value).toEqual([]);
    expect(box.active.value).toBe(-1);
  });

  it('déplace le résultat actif en boucle, ouvre la liste fermée et va aux extrémités', async () => {
    const search = vi.fn().mockResolvedValue(OPTIONS);
    const { box } = setup(search);
    box.move(1);
    expect(box.open.value).toBe(true);
    await vi.runAllTimersAsync();
    expect(search).toHaveBeenCalledWith('', expect.any(AbortSignal));
    box.move(-1);
    expect(box.active.value).toBe(2);
    box.move(1);
    expect(box.active.value).toBe(0);
    box.edge(true);
    expect(box.active.value).toBe(2);
    box.edge(false);
    expect(box.active.value).toBe(0);
  });

  it('choisit un résultat sélectionnable, vide la saisie et ferme ; refuse un résultat non sélectionnable', async () => {
    const { box, onSelect } = setup(vi.fn().mockResolvedValue(OPTIONS));
    box.input('a');
    await vi.runAllTimersAsync();
    expect(box.choose(1)).toBe(false);
    expect(onSelect).not.toHaveBeenCalled();
    expect(box.open.value).toBe(true);

    expect(box.choose(2)).toBe(true);
    expect(onSelect).toHaveBeenCalledWith(OPTIONS[2]);
    expect(box.term.value).toBe('');
    expect(box.open.value).toBe(false);
    expect(box.choose()).toBe(false);
  });

  it('annule la recherche en attente à la fermeture et à la fin de la portée', async () => {
    const search = vi.fn().mockResolvedValue(OPTIONS);
    const { box, scope } = setup(search);
    box.input('a');
    box.close();
    await vi.runAllTimersAsync();
    expect(search).not.toHaveBeenCalled();
    expect(box.loading.value).toBe(false);

    box.input('b');
    scope.stop();
    await vi.runAllTimersAsync();
    expect(search).not.toHaveBeenCalled();
  });
});
