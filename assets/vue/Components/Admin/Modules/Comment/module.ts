/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Module Commentaires : liste, modération groupée et modération d'un commentaire, derniers commentaires sur le tableau
 * de bord
 */
import { collectionRoute, defineAdminModule, formRoute } from '@/vue/Composables/Admin/defineAdminModule';
import { commentCollection, commentForm } from '@admin/Modules/Comment/screens';

export default defineAdminModule({
  id: 'comment',
  domains: ['comment'],
  badges: ['/admin/comments'],
  dashboard: [
    {
      id: 'comment_last',
      component: () => import('@admin/Modules/Comment/Dashboard/CommentLastBlock.vue'),
      operation: 'admin_comment_get_collection',
      position: 40,
      size: 'half',
    },
  ],
  routes: [
    collectionRoute('/comments', 'comment_index', commentCollection),
    formRoute('/comments/:id(\\d+)', 'comment_edit', commentForm, ['comment_index']),
  ],
});
