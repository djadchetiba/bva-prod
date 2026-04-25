<script setup>
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { useRouter } from 'vue-router'
import { ref } from 'vue'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()
const searchQuery = ref('')

const handleLogout = async () => {
  await auth.logout()
  router.push('/login')
}

const handleSearch = () => {
  const q = searchQuery.value.trim()
  if (q) {
    router.push({ path: '/orders', query: { search: q } })
    searchQuery.value = ''
  }
}
</script>

<template>
  <div class="h-16 border-b border-[var(--color-border)] bg-[var(--color-background)] flex items-center justify-between px-6 shrink-0">
    <!-- Left side -->
    <div class="flex items-center gap-4">
      <form @submit.prevent="handleSearch" class="relative w-64">
        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
          <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>
        <input type="text" v-model="searchQuery" class="input-base pl-10 h-9 text-sm" placeholder="Search orders... (Enter)" />
      </form>
    </div>

    <!-- Right side -->
    <div class="flex items-center gap-4">
      <button @click="ui.toggleDarkMode()" class="p-2 text-gray-400 hover:text-white rounded-lg hover:bg-white/5 transition-colors">
        <svg v-if="ui.darkMode" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
        </svg>
        <svg v-else class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
        </svg>
      </button>

      <div class="h-5 w-px bg-white/10"></div>

      <button @click="handleLogout" class="text-sm font-medium text-gray-400 hover:text-white transition-colors">
        Logout
      </button>

      <router-link v-if="auth.role !== 'accountant'" to="/orders/new" class="btn-primary py-1.5 text-sm ml-2">
        New order
      </router-link>
    </div>
  </div>
</template>
