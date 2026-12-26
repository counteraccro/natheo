/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module carrousel de Natheo-Editor : carrousel existant affiché entre deux paragraphes. Il est chargé sans condition de
 * droit, un carrousel déjà cité étant gardé par un utilisateur qui n'y a pas accès
 */
import { VueNodeViewRenderer } from '@tiptap/vue-3';
import CarouselCard from '@admin/Editors/NatheoEditor/Modules/Carousel/CarouselCard.vue';
import { defineNatheoEditorModule } from '@/vue/Composables/Admin/Editor/NatheoEditor/defineNatheoEditorModule';
import { NatheoCarousel, onCarousel } from '@/vue/Composables/Admin/Editor/NatheoEditor/carouselNode';
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';

export default defineNatheoEditorModule({
  id: 'carousel',
  position: 117,
  domains: ['carousel'],
  extensions: () => [NatheoCarousel(() => VueNodeViewRenderer(CarouselCard))],
  dialog: () =>
    import('@admin/Editors/NatheoEditor/Modules/Carousel/CarouselDialog.vue').then((loaded) => loaded.default),
  commands: [
    {
      id: 'carousel',
      label: t('admin_ui.natheo_editor.command.carousel'),
      hint: t('admin_ui.natheo_editor.hint.carousel'),
      icon: 'carousel',
      group: 'insert',
      operation: 'admin_carousel_get_collection',
      isActive: onCarousel,
      // Une cellule contient du texte sur une seule ligne
      isEnabled: (editor) => !editor.isActive('table'),
    },
    {
      id: 'carouselEdit',
      label: t('admin_ui.natheo_editor.carousel_edit'),
      icon: 'edit',
      group: 'carousel',
      shortcut: 'Enter',
      operation: 'admin_carousel_get_collection',
      visible: onCarousel,
      doubleClick: 'carousel',
    },
    {
      id: 'carouselRemove',
      label: t('admin_ui.natheo_editor.carousel_remove'),
      icon: 'trash',
      group: 'carousel',
      visible: onCarousel,
      run: (editor) => editor.chain().focus().deleteSelection().run(),
    },
  ],
});
