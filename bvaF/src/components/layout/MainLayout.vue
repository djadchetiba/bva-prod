<script setup>
import Sidebar from './Sidebar.vue'
import Topbar from './Topbar.vue'
import { useUiStore } from '@/stores/ui'

const ui = useUiStore()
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
      <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 relative">
        <div class="max-w-7xl mx-auto min-h-full">
          <slot></slot>
        </div>
      </main>
    </div>
  </div>
</template>
