<script setup lang="ts">
import type { Block } from './api'

/**
 * One page of a parse as a map: each block that has a box, drawn where it
 * sits. Boxes are fractions of the page, so the map needs no image of it.
 * The chosen blocks (an extraction's citations, or the block picked from the
 * list) are marked; picking a box emits its reference.
 */
const props = defineProps<{ blocks: Block[], chosen?: string[] }>()
const emit = defineEmits<{ pick: [reference: string] }>()

const boxes = computed(() => props.blocks.filter(block => block.box !== null))

function place(block: Block): Record<string, string> {
  const box = block.box!

  return { left: `${box.left * 100}%`, top: `${box.top * 100}%`, width: `${box.width * 100}%`, height: `${box.height * 100}%` }
}
</script>

<template>
  <div class="relative w-full overflow-hidden rounded-md border border-default bg-elevated/40" style="aspect-ratio: 8.5 / 11" data-testid="tarmac-page-map">
    <div
      v-for="block in boxes"
      :key="block.reference"
      class="absolute cursor-pointer rounded-sm border text-[10px] leading-none"
      :class="chosen?.includes(block.reference) ? 'border-primary bg-primary/25 z-10' : (block.grounding === 'measured' ? 'border-muted bg-default/60' : 'border-dashed border-muted bg-default/40')"
      :style="place(block)"
      :title="`${block.reference} · ${block.type}`"
      :data-testid="`tarmac-box-${block.reference}`"
      :data-chosen="chosen?.includes(block.reference) ? 'true' : 'false'"
      role="button"
      tabindex="0"
      @click="emit('pick', block.reference)"
      @keydown.enter="emit('pick', block.reference)"
    >
      <span class="px-0.5 text-dimmed">{{ block.reference }}</span>
    </div>
  </div>
</template>
