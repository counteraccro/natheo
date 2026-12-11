<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Option de l'utilisateur : vignettes pour la disposition, champ partagé avec les options système pour les autres,
 * mention de l'enregistrement
 */
import { computed } from 'vue';
import { UiChoiceCards, UiField, UiIcon } from '@ui';
import OptionField from '@admin/Option/OptionField.vue';
import { THEME_OPTION, type UserOptions } from '@/vue/Composables/Admin/Account/useUserOptions';
import { themeThumbnail } from '@/vue/Composables/Admin/loadAdminTheme';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminOption, AdminOptionValue } from '@/ts/Admin/Api/AdminOption.type';

const props = defineProps<{ option: AdminOption; options: UserOptions }>();

const { t } = useAdminContext();
const saved = computed(() => props.options.saved.value === props.option.id);
const disabled = computed(() => !props.option.permissions.edit || props.options.saving.value !== null);
const choose = (value: AdminOptionValue | string | number | null | undefined): void =>
  void props.options.save(props.option, typeof value === 'boolean' ? value : String(value ?? ''));
</script>

<template>
  <div v-if="option.id === THEME_OPTION" class="flex flex-col gap-1.5">
    <UiField :label="option.label" :help="option.help ?? undefined">
      <UiChoiceCards
        :model-value="String(option.value ?? '')"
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
    </UiField>
    <span v-if="saved" class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-success" role="status">
      <UiIcon name="check" class="size-4" />
      {{ t('admin_app.option.saved') }}
    </span>
  </div>
  <OptionField
    v-else
    :option="option"
    :model-value="option.value ?? ''"
    :disabled="disabled"
    :saved="saved"
    @update:model-value="choose"
  />
</template>
