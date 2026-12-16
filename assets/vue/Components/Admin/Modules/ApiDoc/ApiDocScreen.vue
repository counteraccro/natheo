<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Documentation de l'API : Swagger UI sur la spécification complète, appels faits avec la session
 */
import { computed, onMounted, ref, shallowRef } from 'vue';
import { AdminPageHeader, UiAlert, UiButton } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';
import { pageNonce } from '@/vue/Composables/Admin/pageNonce';
import { SwaggerUiLoadError, loadSwaggerUi, renderSwaggerUi } from '@/vue/Composables/Admin/ApiDoc/swaggerUi';
import { notifyApiError } from '@/vue/Composables/Global/Api/notifyApiError';
import type { AdminApiDocumentation, OpenApiSpec } from '@/ts/Admin/Api/AdminApiDocumentation.type';
import '@admin/Modules/ApiDoc/swagger-ui.css';

const { api, t, bootstrap } = useAdminContext();
const host = ref<HTMLElement | null>(null);
const spec = shallowRef<OpenApiSpec | null>(null);
const state = ref<'loading' | 'ready' | 'error'>('loading');
const pathCount = computed(() => Object.keys(spec.value?.paths ?? {}).length);
const publicUrl = bootstrap.urls.apiDocs;

usePageTitle(() => ({ title: t('api_doc.screen.title'), icon: 'file-code' }));

onMounted(async () => {
  try {
    const [documentation, bundle] = await Promise.all([
      api.get<AdminApiDocumentation>('/admin/api_documentation'),
      loadSwaggerUi(bootstrap.urls.swaggerUi ?? '', pageNonce()),
    ]);
    spec.value = documentation.spec;
    if (host.value) {
      renderSwaggerUi(bundle, host.value, documentation.spec, bootstrap.api.prefix, () => api.authorization());
    }
    state.value = 'ready';
  } catch (caught) {
    state.value = 'error';
    if (!(caught instanceof SwaggerUiLoadError)) notifyApiError(caught);
  }
});
</script>

<template>
  <AdminPageHeader :title="t('api_doc.screen.title')" icon="file-code">
    <template #description>
      {{ t('api_doc.screen.description') }}
    </template>
    <template v-if="publicUrl" #actions>
      <UiButton :href="publicUrl" icon="external" target="_blank" rel="noopener">
        {{ t('api_doc.screen.public_link') }}
        <span class="sr-only">{{ t('api_doc.screen.new_tab') }}</span>
      </UiButton>
    </template>
  </AdminPageHeader>

  <ul v-if="spec" class="m-0 mt-3 flex list-none flex-wrap gap-1.5 p-0 text-[12px] font-semibold text-fg-muted">
    <li class="rounded-full bg-surface px-2.5 py-0.5 shadow-[inset_0_0_0_1px_var(--line)]">
      {{ t('api_doc.screen.api_version', { version: spec.info.version }) }}
    </li>
    <li class="rounded-full bg-surface px-2.5 py-0.5 shadow-[inset_0_0_0_1px_var(--line)]">
      {{ t('api_doc.screen.openapi_version', { version: spec.openapi }) }}
    </li>
    <li class="rounded-full bg-surface px-2.5 py-0.5 shadow-[inset_0_0_0_1px_var(--line)]">
      {{ t('api_doc.screen.path_count', { count: pathCount }) }}
    </li>
  </ul>

  <UiAlert v-if="state === 'error'" variant="danger" class="mt-6">{{ t('api_doc.screen.load_error') }}</UiAlert>
  <section
    v-else
    class="api-doc mt-6 min-w-0 overflow-hidden rounded-lg border border-line bg-bg shadow-panel"
    :aria-label="t('api_doc.screen.operations')"
    :aria-busy="state === 'loading' || undefined"
  >
    <p v-if="state === 'loading'" class="m-0 p-12 text-center text-fg-muted">{{ t('api_doc.screen.loading') }}</p>
    <div ref="host" />
  </section>
</template>
