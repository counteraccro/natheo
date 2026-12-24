<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vignette d'un type de menu : page miniature dessinée selon la disposition du type (useMenus)
 */
import { computed } from 'vue';
import { menuLayoutOf } from '@/vue/Composables/Front/useMenus';
import type { MenuPosition, MenuType } from '@/ts/Front/Api/Menu.type';

type Part = 'band' | 'panel' | 'item' | 'line' | 'body' | 'stroke';
interface Shape {
  part: Part;
  x?: number;
  y?: number;
  width?: number;
  height?: number;
  d?: string;
}

const props = defineProps<{ type: MenuType; position: MenuPosition; selected?: boolean }>();

const CLASSES: Record<Part, string> = {
  band: 'fill-bg stroke-line-strong stroke-[0.75]',
  panel: 'fill-bg stroke-field stroke-[0.9]',
  item: 'fill-fg-subtle',
  line: 'fill-field',
  body: 'fill-line-strong',
  stroke: 'fill-none stroke-fg-subtle stroke-[1.2]',
};
const SELECTED: Partial<Record<Part, string>> = {
  panel: 'fill-primary-soft stroke-primary stroke-[0.9]',
  item: 'fill-primary',
  line: 'fill-primary',
};

const box = (part: Part, x: number, y: number, width: number, height: number): Shape => ({
  part,
  x,
  y,
  width,
  height,
});
const bars = (x: number, y: number, count: number, width = 12, gap = 4): Shape[] =>
  Array.from({ length: count }, (_, i) => box('item', x + i * (width + gap), y, width, 3));
const lines = (x: number, y: number, count: number, width: number, step = 6, part: Part = 'line'): Shape[] =>
  Array.from({ length: count }, (_, i) => box(part, x, y + i * step, width - (i % 2) * 4, 2.5));
const body = (x: number, y: number, width: number, count = 4): Shape[] => lines(x, y, count, width, 7, 'body');
const stroke = (d: string): Shape => ({ part: 'stroke', d });

const shapes = computed<Shape[]>(() => {
  const layout = menuLayoutOf(props.type);
  const header = [box('band', 6, 6, 108, 12), ...bars(14, 10.5, 5)];
  const side = props.position === 'right' ? 78 : 6;
  const text = props.position === 'right' ? 12 : 50;
  const footer = (y: number, height: number): Shape[] => [
    ...body(14, 10, 92, y > 50 ? 5 : 4),
    box('band', 6, y, 108, height),
  ];
  switch (layout.kind) {
    case 'sidebar':
      return [
        box('band', 6, 6, 108, 12),
        stroke('M11 10h7M11 12h7M11 14h7'),
        box('panel', 6, 21, 40, 49),
        ...lines(12, 28, 6, 26, 6.5),
        ...body(54, 28, 52, 5),
      ];
    case 'mega': {
      const width = 96 / layout.columns;
      return [
        ...header,
        box('panel', 6, 21, 108, 34),
        ...Array.from({ length: layout.columns }, (_, i) => [
          box('item', 12 + i * width, 27, Math.min(16, width - 8), 3),
          ...lines(12 + i * width, 34, 3, Math.min(22, width - 6), 5.5),
        ]).flat(),
        ...body(14, 62, 80, 1),
      ];
    }
    case 'vertical':
      return [box('panel', side, 6, 36, 64), ...lines(side + 6, 14, 7, 22, 7), ...body(text, 14, 56, 7)];
    case 'accordion':
      return [
        box('panel', side, 6, 36, 64),
        box('item', side + 5, 13, 18, 3),
        stroke(`M${side + 27} 13.5l2 2 2-2`),
        ...lines(side + 10, 21, 3, 17, 6),
        box('item', side + 5, 42, 18, 3),
        stroke(`M${side + 28} 42l2 2-2 2`),
        box('item', side + 5, 52, 16, 3),
        stroke(`M${side + 28} 52l2 2-2 2`),
        ...body(text, 14, 56, 7),
      ];
    case 'columns':
      return [
        ...footer(40, 30),
        ...Array.from({ length: 3 }, (_, i) => [
          box('item', 16 + i * 32, 46, 16, 3),
          ...lines(16 + i * 32, 53, 3, 20, 5),
        ]).flat(),
      ];
    case 'row':
      return [...footer(54, 16), ...bars(layout.align === 'center' ? 38 : 62, 60.5, 3)];
    default:
      return [...header, box('panel', 28, 21, 34, 26), ...lines(33, 27, 3, 22), ...body(14, 54, 80, 2)];
  }
});

const classOf = (part: Part): string => (props.selected ? (SELECTED[part] ?? CLASSES[part]) : CLASSES[part]);
</script>

<template>
  <svg viewBox="0 0 120 76" class="block h-auto w-full" aria-hidden="true">
    <rect class="fill-surface stroke-line" x="0.5" y="0.5" width="119" height="75" rx="7" />
    <template v-for="(shape, index) in shapes" :key="index">
      <path v-if="shape.d" :d="shape.d" :class="classOf(shape.part)" stroke-linecap="round" stroke-linejoin="round" />
      <rect
        v-else
        :class="classOf(shape.part)"
        :x="shape.x"
        :y="shape.y"
        :width="shape.width"
        :height="shape.height"
        :rx="shape.part === 'band' || shape.part === 'panel' ? 3 : 1.25"
      />
    </template>
  </svg>
</template>
