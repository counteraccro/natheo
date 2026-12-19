<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Texte dont les occurrences du terme sont surlignées, sans tenir compte de la casse ni des accents
 */
import { computed } from 'vue';
import { highlightParts } from '@/vue/Composables/Admin/Ui/highlightParts';

const props = defineProps<{ text: string; term: string }>();

const parts = computed(() => highlightParts(props.text, props.term));
</script>

<template>
  <span
    ><template v-for="(part, index) in parts" :key="index"
      ><mark
        v-if="part.match"
        class="rounded-xs bg-primary-soft px-px font-bold text-on-primary-soft"
        >{{ part.text }}</mark
      ><template v-else>{{ part.text }}</template></template
    ></span
  >
</template>
