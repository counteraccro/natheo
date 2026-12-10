<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Option de l'utilisateur : libellé, aide, liste de valeurs ou vignettes de la disposition, mention de
 * l'enregistrement
 */
import { computed } from 'vue';
import { UiChoiceCards, UiField, UiIcon, UiSelect } from '@ui';
import { THEME_OPTION, type UserOptions } from '@/vue/Composables/Admin/Account/useUserOptions';
import { themeThumbnail } from '@/vue/Composables/Admin/loadAdminTheme';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminUserOption } from '@/ts/Admin/Api/AdminAccount.type';

const props = defineProps<{ option: AdminUserOption; options: UserOptions }>();

const { t } = useAdminContext();
const disabled = computed(() => !props.option.permissions.edit || props.options.saving.value !== null);
const choose = (value: string | number | null | undefined): void =>
  void props.options.save(props.option, String(value ?? ''));
</script>

<template>
  <div class="flex flex-col gap-1.5">
    <UiField :label="option.label" :help="option.help ?? undefined">
      <UiChoiceCards
        v-if="option.id === THEME_OPTION"
        :model-value="option.value"
        :options="option.choices"
        :disabled="disabled"
        class="grid max-w-[480px] grid-cols-2 gap-3"
        @update:model-value="choose"
      >
        <template #thumbnail="{ option: choice }">
          <span
            aria-hidden="true"
            class="relative block h-[72px] overflow-hidden rounded-[6px] border border-line bg-canvas"
          >
            <component :is="themeThumbnail(choice.value)" v-if="themeThumbnail(choice.value)" />
          </span>
        </template>
      </UiChoiceCards>
      <div v-else class="max-w-[320px]">
        <UiSelect
          :model-value="option.value"
          :options="option.choices"
          :disabled="disabled"
          @update:model-value="choose"
        />
      </div>
    </UiField>
    <span
      v-if="options.saved.value === option.id"
      class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-success"
      role="status"
    >
      <UiIcon name="check" class="size-4" />
      {{ t('user.account_options.saved') }}
    </span>
  </div>
</template>
