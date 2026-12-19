/** Origine d'une vidéo citée dans un texte */
export type VideoProvider = 'file' | 'youtube' | 'dailymotion';

/** Vidéo reconnue à son adresse */
export interface VideoSource {
  provider: VideoProvider;
  /** Identifiant chez l'hébergeur, null pour un fichier */
  id: string | null;
  /** Adresse écrite dans le texte */
  url: string;
}
