<script setup>
import { RouterView } from 'vue-router'
import { useUiStore } from '@/stores/ui'
import { onMounted } from 'vue'

const ui = useUiStore()

onMounted(() => {
  ui.initTheme()
  ui.setLanguage(ui.language)
})
</script>

<template>
  <RouterView />
</template>
