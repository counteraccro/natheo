<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Choix du rôle d'un utilisateur, avec la description de chaque rôle ; le rôle super administrateur n'est proposé
 * qu'au fondateur (ou affiché quand le compte l'a déjà)
 */
import { computed } from 'vue';
import { UiField } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { USER_ROLES } from '@admin/Modules/User/userRoles';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminUser } from '@/ts/Admin/Api/AdminUser.type';

const props = defineProps<{ data: Partial<AdminUser>; screen: FormScreenState<AdminUser>; role?: string }>();
const emit = defineEmits<{ 'update:role': [value: string] }>();

const { t, bootstrap } = useAdminContext();
const readonly = computed(() => !props.screen.canEdit.value);
const roles = computed(() =>
  USER_ROLES.filter((role) => role.value !== 'super_admin' || bootstrap.user.founder || props.role === 'super_admin')
);
</script>

<template>
  <UiField
    name="role"
    :label="t('user.editor.role')"
    :help="bootstrap.user.founder || readonly ? undefined : t('user.editor.role_founder_help')"
  >
    <div role="radiogroup" class="grid gap-2">
      <label
        v-for="option in roles"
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
          name="user-role"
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
