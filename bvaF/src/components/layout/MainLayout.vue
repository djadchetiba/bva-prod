<script setup>
import Sidebar from './Sidebar.vue'
import Topbar from './Topbar.vue'
</script>

<template>
  <div class="flex h-screen w-full overflow-hidden bg-[var(--color-background)]">
    <Sidebar />
    <div class="flex flex-col flex-1 min-w-0">
      <Topbar />
      <main class="flex-1 overflow-y-auto p-6">
        <div class="max-w-6xl mx-auto h-full">
          <slot></slot>
        </div>
      </main>
    </div>
  </div>
</template>
