/*!
 * Author : Gourdon Aymeric
 * Version : 1.0
 * Point d'entrée des pages d'authentification du back-office
 */
import '@fontsource-variable/figtree';
import './styles/app_admin_auth.css';
import { createApp } from 'vue';
import AuthApp from '@admin/Auth/AuthApp.vue';
import { AUTH_CONTEXT, createAuthContext } from '@/vue/Composables/Admin/Auth/useAuthContext';
import type { AdminAuthBootstrap } from '@/ts/Admin/Auth/AdminAuth.type';

const bootstrap = JSON.parse(
  document.getElementById('admin-auth-bootstrap')?.textContent ?? '{}'
) as AdminAuthBootstrap;

createApp(AuthApp).provide(AUTH_CONTEXT, createAuthContext(bootstrap)).mount('#admin-auth');
