<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Plan des étapes : un bloc du logo par étape, rempli quand elle est terminée, qui la rouvre d'un clic
 */
import { computed } from 'vue';
import { UiIcon } from '@ui';
import { INSTALL_SCREENS } from '@/vue/Composables/Install/useInstallation';
import { useInstallContext } from '@/vue/Composables/Install/useInstallContext';
import { useStepLabels } from '@/vue/Composables/Install/useStepLabels';

const { t, installation } = useInstallContext();
const labels = useStepLabels();

const SPANS = ['col-span-6', 'col-span-3', 'col-span-3', 'col-span-2', 'col-span-2', 'col-span-2'];
const DONE = [
  'bg-mod-full text-on-mod',
  'bg-mod-half text-on-mod',
  'bg-mod-half text-on-mod',
  'bg-mod-third-a text-on-mod-third-a',
  'bg-mod-third-a text-on-mod-third-a',
  'bg-mod-third-b text-on-mod',
];

const tiles = computed(() => {
  const current = INSTALL_SCREENS.indexOf(installation.screen.value);
  return INSTALL_SCREENS.map((screen, index) => {
    const isDone = index < current || installation.screen.value === 'finished';
    const isCurrent = index === current && !isDone;
    return {
      screen,
      number: index + 1,
      isDone,
      isCurrent,
      openable: installation.canOpen(screen) && !installation.launched.value,
      span: SPANS[index],
      classes: isDone
        ? `border-transparent ${DONE[index]}`
        : isCurrent
          ? 'border-primary bg-bg text-fg shadow-[0_0_0_1px_var(--primary)]'
          : 'border-line-strong bg-transparent text-fg-subtle',
    };
  });
});
</script>

<template>
  <nav :aria-label="t('installation.layout.steps')" class="m-auto w-full max-w-[440px] py-6">
    <ol class="m-0 grid list-none auto-rows-[clamp(92px,15vh,128px)] grid-cols-6 gap-2.5 p-0">
      <li v-for="tile in tiles" :key="tile.screen" :class="tile.span">
        <component
          :is="tile.openable ? 'button' : 'div'"
          :type="tile.openable ? 'button' : undefined"
          :aria-current="tile.isCurrent ? 'step' : undefined"
          class="flex size-full flex-col justify-between rounded-[10px] border p-3 text-left text-[13.5px] leading-tight font-semibold transition-[background-color,border-color] duration-350 motion-reduce:transition-none"
          :class="[tile.classes, tile.openable && 'ui-ring cursor-pointer hover:brightness-95']"
          @click="tile.openable && installation.open(tile.screen)"
        >
          <span class="h-[18px] tabular-nums">
            <template v-if="tile.isDone">
              <UiIcon name="check" class="size-[18px]" />
              <span class="sr-only">{{ t('installation.layout.step_done') }}</span>
            </template>
            <template v-else>{{ tile.number }}</template>
          </span>
          {{ labels[tile.screen] }}
        </component>
      </li>
    </ol>
  </nav>
</template>
