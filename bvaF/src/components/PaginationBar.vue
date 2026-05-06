<script setup>
import { useI18n } from '@/composables/useI18n'

const { t } = useI18n()

const props = defineProps({
  currentPage: { type: Number, required: true },
  lastPage: { type: Number, required: true },
  total: { type: Number, default: 0 },
  perPage: { type: Number, default: 20 },
})

const emit = defineEmits(['change'])

const pages = (() => {
  const current = props.currentPage
  const last = props.lastPage
  const delta = 2
  const range = []
  const left = Math.max(2, current - delta)
  const right = Math.min(last - 1, current + delta)

  range.push(1)
  if (left > 2) range.push('...')
  for (let i = left; i <= right; i++) range.push(i)
  if (right < last - 1) range.push('...')
  if (last > 1) range.push(last)

  return range
})()
</script>

<template>
  <div v-if="lastPage > 1" class="flex items-center justify-between px-4 py-3 border-t border-[var(--color-border)]">
    <span class="text-xs text-[var(--color-text-secondary)]">
      {{ t('pagination.showing') }} {{ (currentPage - 1) * perPage + 1 }}–{{ Math.min(currentPage * perPage, total) }} {{ t('pagination.of') }} {{ total }}
    </span>
    <div class="flex items-center gap-1">
      <button
        :disabled="currentPage <= 1"
        @click="emit('change', currentPage - 1)"
        class="w-8 h-8 rounded flex items-center justify-center text-sm transition-colors"
        :class="currentPage <= 1 ? 'text-[var(--color-text-secondary)]/30 cursor-not-allowed' : 'text-[var(--color-text-secondary)] hover:bg-white/5 hover:text-[var(--color-text-primary)]'"
      >
        ‹
      </button>
      <template v-for="(page, idx) in pages" :key="idx">
        <span v-if="page === '...'" class="w-8 h-8 flex items-center justify-center text-xs text-[var(--color-text-secondary)]">…</span>
        <button
          v-else
          @click="emit('change', page)"
          class="w-8 h-8 rounded flex items-center justify-center text-sm font-medium transition-colors"
          :class="page === currentPage ? 'bg-[var(--color-primary)]/10 text-[var(--color-primary)]' : 'text-[var(--color-text-secondary)] hover:bg-white/5 hover:text-[var(--color-text-primary)]'"
        >
          {{ page }}
        </button>
      </template>
      <button
        :disabled="currentPage >= lastPage"
        @click="emit('change', currentPage + 1)"
        class="w-8 h-8 rounded flex items-center justify-center text-sm transition-colors"
        :class="currentPage >= lastPage ? 'text-[var(--color-text-secondary)]/30 cursor-not-allowed' : 'text-[var(--color-text-secondary)] hover:bg-white/5 hover:text-[var(--color-text-primary)]'"
      >
        ›
      </button>
    </div>
  </div>
</template>
