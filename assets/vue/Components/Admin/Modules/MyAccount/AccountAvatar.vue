<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Avatar de l'utilisateur, ou ses initiales sans image
 */
import { computed } from 'vue';

const props = withDefaults(defineProps<{ src: string | null; name: string; size?: 'md' | 'lg' }>(), { size: 'md' });

const initials = computed(() =>
  props.name
    .split(/[\s.@-]+/)
    .filter(Boolean)
    .map((word) => word[0])
    .join('')
    .slice(0, 2)
    .toUpperCase()
);
</script>

<template>
  <span
    class="grid shrink-0 place-items-center overflow-hidden rounded-full bg-primary-soft font-bold text-on-primary-soft"
    :class="size === 'lg' ? 'size-16 text-xl' : 'size-10 text-sm'"
    aria-hidden="true"
  >
    <img v-if="src" :src="src" alt="" class="size-full object-cover" />
    <template v-else>{{ initials }}</template>
  </span>
</template>
