/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Enregistrement d'un fichier par le navigateur, depuis une adresse ou un fichier reçu de l'API
 */

/**
 * Ouvre une adresse en téléchargement sous le nom donné
 * @param url
 * @param filename
 */
export function saveUrl(url: string, filename: string): void {
  const link = document.createElement('a');
  link.href = url;
  link.download = filename;
  link.rel = 'noopener';
  document.body.append(link);
  link.click();
  link.remove();
}

/**
 * Propose le fichier au téléchargement
 * @param blob
 * @param filename
 */
export function saveBlob(blob: Blob, filename: string): void {
  const url = URL.createObjectURL(blob);
  saveUrl(url, filename);
  window.setTimeout(() => URL.revokeObjectURL(url), 60_000);
}
