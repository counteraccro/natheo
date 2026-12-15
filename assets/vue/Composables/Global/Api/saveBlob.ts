/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Enregistrement d'un fichier reçu de l'API par le navigateur
 */

/**
 * Propose le fichier au téléchargement
 * @param blob
 * @param filename
 */
export function saveBlob(blob: Blob, filename: string): void {
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = filename;
  link.rel = 'noopener';
  document.body.append(link);
  link.click();
  link.remove();
  window.setTimeout(() => URL.revokeObjectURL(url), 60_000);
}
