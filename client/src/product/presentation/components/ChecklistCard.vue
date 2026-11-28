<!-- English description: Renders product form completion guidance. -->
<template>
  <UCard 
    class="surface-card group ring-1 ring-[var(--border-light)] shadow-2xl bg-[var(--bg-surface)] transition-all duration-500 hover:shadow-3xl"
    :ui="{ body: { padding: 'p-8 sm:p-10' } }"
  >
    <div class="space-y-8">
      <div class="flex items-center justify-between">
        <p class="text-[10px] font-black uppercase tracking-[0.4em] text-[var(--text-primary)] pl-1">
          {{ $t('pages.productEditor.checklistLabel') }}
        </p>
        <Icon name="i-ph-list-checks-duotone" class="h-6 w-6 text-primary-300" />
      </div>

      <div class="space-y-5">
        <div 
          v-for="item in items" 
          :key="item.label" 
          class="flex items-center gap-4 group/item"
        >
          <div 
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl transition-all duration-500"
            :class="item.done
              ? 'bg-[var(--color-success)] text-[var(--text-inverse)] shadow-[var(--shadow-sm)]'
              : 'bg-[var(--bg-muted)] text-[var(--text-tertiary)] ring-1 ring-[var(--border-light)]'"
          >
            <Icon :name="item.done ? 'i-ph-check-bold' : 'i-ph-circle-duotone'" class="h-5 w-5" />
          </div>
          <div class="space-y-0.5">
            <span 
              class="text-[11px] font-black uppercase tracking-widest text-[var(--text-primary)] transition-colors group-hover/item:text-[var(--text-brand)]"
              :class="{ 'line-through !text-[var(--text-tertiary)]': item.done }"
            >
              {{ item.label }}
            </span>
            <p v-if="!item.done" class="text-[10px] font-bold text-[var(--text-primary)] opacity-60">
              {{ $t('pages.productEditor.required') }}
            </p>
          </div>
        </div>
      </div>

      <div class="pt-6 border-t border-[var(--border-light)]">
        <div class="flex items-center justify-between px-1">
          <p class="text-[10px] font-black uppercase tracking-widest text-[var(--text-primary)]">
            {{ $t('pages.productEditor.completionLabel') }}
          </p>
          <p class="text-[14px] font-black text-[var(--text-primary)]">
            {{ Math.round(donePercent) }}%
          </p>
        </div>
        <div class="mt-4 h-2 w-full rounded-full bg-[var(--bg-muted)] ring-1 ring-[var(--border-light)] overflow-hidden">
          <div 
            class="h-full bg-[var(--bg-brand)] transition-all duration-1000 shadow-[var(--shadow-brand)]"
            :style="{ width: `${donePercent}%` }" 
          />
        </div>
      </div>
    </div>
  </UCard>
</template>

<script setup lang="ts">
import { computed } from "vue"
import type { ProductChecklistItem } from "../../domain/types/product-editor.types"

const props = withDefaults(defineProps<{
  title?: string
  items: ProductChecklistItem[]
}>(), {
  title: undefined,
})

const donePercent = computed(() => {
  if (!props.items.length) return 0
  const doneCount = props.items.filter(item => item.done).length
  return (doneCount / props.items.length) * 100
})
</script>
