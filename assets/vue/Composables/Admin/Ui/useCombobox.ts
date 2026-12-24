/**
 * @author Gourdon Aymeric
 * @version 1.0
 * État d'une liste à recherche : saisie différée, réponse dépassée abandonnée, résultat actif au clavier, choix d'un
 * résultat sélectionnable
 */
import { onScopeDispose, ref, shallowRef } from 'vue';
import type { ComboboxOption, ComboboxSearch } from '@/ts/Admin/Ui/Form/UiCombobox.type';

/** Délai entre la dernière frappe et la recherche, en millisecondes */
export const COMBOBOX_DELAY = 250;

/**
 * Crée l'état
 * @param search recherche du module
 * @param onSelect appelé avec le résultat choisi
 * @param delay délai avant la recherche
 */
export function useCombobox<V extends string | number>(
  search: () => ComboboxSearch<V>,
  onSelect: (option: ComboboxOption<V>) => void,
  delay = COMBOBOX_DELAY
) {
  const term = ref('');
  const open = ref(false);
  const options = shallowRef<ComboboxOption<V>[]>([]);
  const active = ref(-1);
  const loading = ref(false);
  const failed = ref(false);
  let timer: ReturnType<typeof setTimeout> | undefined;
  let controller: AbortController | null = null;

  const cancel = (): void => {
    clearTimeout(timer);
    controller?.abort();
    controller = null;
  };

  const run = async (): Promise<void> => {
    cancel();
    const current = new AbortController();
    controller = current;
    loading.value = true;
    failed.value = false;
    try {
      const found = await search()(term.value.trim(), current.signal);
      if (current.signal.aborted) return;
      options.value = found;
      active.value = found.length > 0 ? 0 : -1;
    } catch {
      if (current.signal.aborted) return;
      options.value = [];
      active.value = -1;
      failed.value = true;
    } finally {
      if (controller === current) {
        controller = null;
        loading.value = false;
      }
    }
  };

  /** Ouvre la liste et lance la recherche du terme courant */
  const show = (): void => {
    open.value = true;
    void run();
  };

  const close = (): void => {
    cancel();
    loading.value = false;
    open.value = false;
    active.value = -1;
  };

  onScopeDispose(cancel);

  return {
    term,
    open,
    options,
    active,
    loading,
    failed,
    show,
    close,
    /** Nouveau terme saisi : recherche après le délai */
    input(value: string): void {
      term.value = value;
      open.value = true;
      clearTimeout(timer);
      loading.value = true;
      timer = setTimeout(() => void run(), delay);
    },
    /** Déplace le résultat actif, en boucle ; ouvre la liste fermée */
    move(step: number): void {
      if (!open.value) return show();
      const count = options.value.length;
      if (count > 0) active.value = (active.value + step + count) % count;
    },
    /** Premier ou dernier résultat */
    edge(last: boolean): void {
      if (options.value.length > 0) active.value = last ? options.value.length - 1 : 0;
    },
    /**
     * Choisit un résultat sélectionnable, vide la saisie et ferme la liste
     * @param index résultat, l'actif sans lui
     * @return true quand un résultat est choisi
     */
    choose(index = active.value): boolean {
      const option = options.value[index];
      if (!open.value || !option || option.disabled) return false;
      term.value = '';
      close();
      onSelect(option);
      return true;
    },
  };
}
