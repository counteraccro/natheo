<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Nom de l'email et sa description, colonne de la liste
 */
import type { AdminMail } from '@/ts/Admin/Api/AdminMail.type';

defineProps<{ row: Pick<AdminMail, 'title' | 'description'> }>();
</script>

<template>
  <span class="flex min-w-0 flex-col gap-0.5">
    <span class="font-semibold text-fg">{{ row.title }}</span>
    <span class="text-[13px] text-fg-subtle">{{ row.description }}</span>
  </span>
</template>
