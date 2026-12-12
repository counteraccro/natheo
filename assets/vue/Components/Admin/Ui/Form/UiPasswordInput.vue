<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Champ mot de passe avec bouton Afficher / Masquer
 */
import { ref } from 'vue';
import UiIcon from '@/vue/Components/Global/Ui/UiIcon.vue';
import UiInput from '@admin/Ui/Form/UiInput.vue';
import { useUiLabels } from '@/vue/Composables/Admin/Ui/useUiLabels';

defineOptions({ inheritAttrs: false });

defineProps<{ autocomplete: 'current-password' | 'new-password' }>();

const model = defineModel<string>({ default: '' });
const labels = useUiLabels();
const shown = ref(false);
</script>

<template>
  <div class="relative">
    <UiInput
      v-model="model"
      v-bind="$attrs"
      :type="shown ? 'text' : 'password'"
      :autocomplete="autocomplete"
      class="pr-10"
    />
    <button
      type="button"
      class="ui-ring absolute top-1/2 right-1.5 grid size-7 -translate-y-1/2 cursor-pointer place-items-center rounded-sm border-0 bg-transparent text-fg-subtle hover:text-fg"
      :aria-pressed="shown"
      :aria-label="shown ? labels.passwordInput.hide : labels.passwordInput.show"
      @click="shown = !shown"
    >
      <UiIcon :name="shown ? 'eye-slash' : 'eye'" class="size-4" />
    </button>
  </div>
</template>
