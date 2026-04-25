<script setup>
import { RouterView } from 'vue-router'
import { useUiStore } from '@/stores/ui'
import { onMounted } from 'vue'

const ui = useUiStore()

onMounted(() => {
  ui.initTheme()
})
</script>

<template>
  <RouterView />
</template>
