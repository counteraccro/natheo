<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rôle d'un token public, avec ce que chaque rôle permet
 */
import { computed } from 'vue';
import { UiField } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { API_TOKEN_ROLES } from '@admin/Modules/ApiToken/apiTokenTypes';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminApiToken } from '@/ts/Admin/Api/AdminApiToken.type';

const props = defineProps<{ data: Partial<AdminApiToken>; screen: FormScreenState<AdminApiToken>; role?: string }>();
const emit = defineEmits<{ 'update:role': [value: string] }>();

const { t } = useAdminContext();
const readonly = computed(() => !props.screen.canEdit.value);
</script>

<template>
  <UiField name="role" :label="t('api_token.editor.role')">
    <div role="radiogroup" class="grid gap-2">
      <label
        v-for="option in API_TOKEN_ROLES"
        :key="option.value"
        class="grid cursor-pointer grid-cols-[auto_1fr] gap-x-2.5 gap-y-0.5 rounded-lg border px-3 py-2.5 has-[:disabled]:cursor-default has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-primary"
        :class="
          option.value === role
            ? 'border-primary bg-primary-soft ring-1 ring-primary'
            : 'border-line-strong hover:border-field'
        "
      >
        <input
          type="radio"
          name="api-token-role"
          class="row-span-2 mt-0.5 accent-primary"
          :value="option.value"
          :checked="option.value === role"
          :disabled="readonly"
          @change="emit('update:role', option.value)"
        />
        <span class="font-[650] text-fg">{{ t(option.label) }}</span>
        <span class="text-[12.5px] text-fg-muted">{{ t(option.help) }}</span>
      </label>
    </div>
  </UiField>
</template>
