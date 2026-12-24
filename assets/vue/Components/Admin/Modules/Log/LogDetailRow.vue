<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ligne d'un détail en lecture seule, à placer dans une liste <dl>
 */
defineProps<{ label: string }>();
</script>

<template>
  <div class="grid grid-cols-[160px_minmax(0,1fr)] border-b border-line last:border-b-0 max-[860px]:grid-cols-1">
    <dt class="py-3 pr-4 text-[13px] text-fg-subtle max-[860px]:pb-0">{{ label }}</dt>
    <dd class="m-0 py-3 [overflow-wrap:anywhere]"><slot /></dd>
  </div>
</template>
