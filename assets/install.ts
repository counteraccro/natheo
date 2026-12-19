/*!
 * Author : Gourdon Aymeric
 * Version : 1.0
 * Point d'entrée de la page d'installation
 */
import '@fontsource-variable/figtree';
import './styles/app_install.css';
import { createApp } from 'vue';
import InstallApp from '@/vue/Components/Install/InstallApp.vue';
import { INSTALL_CONTEXT, createInstallContext } from '@/vue/Composables/Install/useInstallContext';
import type { InstallBootstrap } from '@/ts/Install/Installation.type';

const bootstrap = JSON.parse(document.getElementById('install-bootstrap')?.textContent ?? '{}') as InstallBootstrap;

createApp(InstallApp).provide(INSTALL_CONTEXT, createInstallContext(bootstrap)).mount('#install');
