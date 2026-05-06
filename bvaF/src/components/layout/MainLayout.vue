<script setup>
import Sidebar from './Sidebar.vue'
import Topbar from './Topbar.vue'
import { useUiStore } from '@/stores/ui'
import { ref, onMounted, onUnmounted } from 'vue'

const ui = useUiStore()

// Pull-to-refresh (mobile only)
const mainRef = ref(null)
const pullDistance = ref(0)
const isRefreshing = ref(false)
const THRESHOLD = 80
let startY = 0
let isPulling = false

const onTouchStart = (e) => {
  if (mainRef.value?.scrollTop === 0 && !isRefreshing.value) {
    startY = e.touches[0].clientY
    isPulling = true
  }
}

const onTouchMove = (e) => {
  if (!isPulling || isRefreshing.value) return
  const delta = e.touches[0].clientY - startY
  if (delta > 0) {
    pullDistance.value = Math.min(delta * 0.5, 120)
    if (pullDistance.value > 10) {
      e.preventDefault()
    }
  } else {
    isPulling = false
    pullDistance.value = 0
  }
}

const onTouchEnd = () => {
  if (!isPulling) return
  isPulling = false
  if (pullDistance.value >= THRESHOLD && !isRefreshing.value) {
    isRefreshing.value = true
    pullDistance.value = 60
    setTimeout(() => { window.location.reload() }, 400)
  } else {
    pullDistance.value = 0
  }
}
</script>

<template>
  <div class="flex h-dvh w-full overflow-hidden bg-[var(--color-background)]">
    <!-- Mobile overlay backdrop -->
    <div
      v-if="ui.sidebarOpen"
      class="fixed inset-0 bg-black/50 z-40 lg:hidden"
      @click="ui.sidebarOpen = false"
    ></div>

    <!-- Sidebar -->
    <aside
      class="fixed inset-y-0 left-0 z-50 w-[260px] transform transition-transform duration-300 ease-in-out bg-[var(--color-sidebar)] lg:relative lg:translate-x-0 lg:w-[220px] shrink-0"
      :class="ui.sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    >
      <Sidebar />
    </aside>

    <!-- Main content area -->
    <div class="flex flex-col flex-1 min-w-0 h-full relative">
      <Topbar />

      <!-- Pull-to-refresh indicator -->
      <div
        class="pull-indicator lg:hidden"
        :class="{ 'pull-indicator--active': pullDistance > 0 }"
        :style="{ height: pullDistance + 'px', opacity: Math.min(pullDistance / THRESHOLD, 1) }"
      >
        <div class="pull-indicator__spinner" :class="{ 'pull-indicator__spinner--spinning': isRefreshing }">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" :style="{ transform: `rotate(${pullDistance * 3}deg)` }">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
        </div>
      </div>

      <main
        ref="mainRef"
        class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 relative"
        @touchstart.passive="onTouchStart"
        @touchmove="onTouchMove"
        @touchend.passive="onTouchEnd"
      >
        <div class="w-full min-h-full">
          <slot></slot>
        </div>
      </main>
    </div>
  </div>
</template>

<style scoped>
.pull-indicator {
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  height: 0;
  transition: height 0.2s ease, opacity 0.2s ease;
}
.pull-indicator--active {
  transition: none;
}
.pull-indicator__spinner {
  color: var(--color-primary);
}
.pull-indicator__spinner--spinning {
  animation: spin 0.8s linear infinite;
}
@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}
</style>
