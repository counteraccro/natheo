/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Action associée à une touche, les raccourcis du navigateur étant laissés de côté
 */

/**
 * @param event
 * @param actions action de chaque touche, par nom de touche
 */
export function runKeyAction(event: KeyboardEvent, actions: Record<string, () => void>): void {
  if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
  const action = actions[event.key];
  if (action === undefined) return;
  event.preventDefault();
  action();
}
