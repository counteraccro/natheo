<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Type d'un nouveau token, repris de la liste d'où vient la création ; il ne change plus ensuite
 */
import { onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { UiField } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { API_TOKEN_SCOPES, scopeOf } from '@admin/Modules/ApiToken/apiTokenTypes';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminApiToken } from '@/ts/Admin/Api/AdminApiToken.type';

defineProps<{ data: Partial<AdminApiToken>; screen: FormScreenState<AdminApiToken>; scope?: string }>();
const emit = defineEmits<{ 'update:scope': [value: string] }>();

const { t } = useAdminContext();
const route = useRoute();

onMounted(() => {
  const fromList = scopeOf(route.query.scope);
  if (fromList) emit('update:scope', fromList);
});
</script>

<template>
  <UiField name="scope" :label="t('api_token.editor.scope')" :help="t('api_token.editor.scope_help')">
    <div role="radiogroup" class="grid grid-cols-2 gap-2 max-sm:grid-cols-1">
      <label
        v-for="option in API_TOKEN_SCOPES"
        :key="option.value"
        class="grid cursor-pointer grid-cols-[auto_1fr] gap-x-2.5 gap-y-0.5 rounded-lg border px-3 py-2.5 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-primary"
        :class="
          option.value === scope
            ? 'border-primary bg-primary-soft ring-1 ring-primary'
            : 'border-line-strong hover:border-field'
        "
      >
        <input
          type="radio"
          name="api-token-scope"
          class="row-span-2 mt-0.5 accent-primary"
          :value="option.value"
          :checked="option.value === scope"
          @change="emit('update:scope', option.value)"
        />
        <span class="font-[650] text-fg">{{ t(option.label) }}</span>
        <span class="text-[12.5px] text-fg-muted">{{ t(option.help) }}</span>
      </label>
    </div>
  </UiField>
</template>
