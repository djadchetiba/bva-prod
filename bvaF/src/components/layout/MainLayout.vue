<script setup>
import Sidebar from './Sidebar.vue'
import Topbar from './Topbar.vue'
</script>

<template>
  <div class="grid grid-cols-[220px_1fr] h-screen w-full overflow-hidden bg-[var(--color-background)]">
    <Sidebar />
    <div class="flex flex-col min-w-0 h-screen overflow-hidden">
      <Topbar />
      <main class="flex-1 overflow-y-auto p-8 relative">
        <div class="max-w-7xl mx-auto min-h-full">
          <slot></slot>
        </div>
      </main>
    </div>
  </div>
</template>
