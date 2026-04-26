<script setup>
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { useRouter } from 'vue-router'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

const handleLogout = async () => {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="h-14 border-b border-[var(--color-border)] bg-[var(--color-background)] flex items-center justify-between px-6 shrink-0">
    <!-- Left side: breadcrumb-style info -->
    <div class="flex items-center gap-2">
      <span class="text-sm font-medium text-[var(--color-text-secondary)]">{{ auth.user?.name || 'User' }}</span>
      <span class="text-xs text-[var(--color-text-secondary)] opacity-50">·</span>
      <span class="text-xs capitalize text-[var(--color-text-secondary)]">{{ auth.role || 'guest' }}</span>
    </div>

    <!-- Right side -->
    <div class="flex items-center gap-3">
      <button
        @click="ui.toggleDarkMode()"
        class="topbar-btn"
      >
        {{ ui.darkMode ? '☀ Light' : '☾ Dark' }}
      </button>

      <div class="h-4 w-px bg-[var(--color-border)]"></div>

      <button @click="handleLogout" class="topbar-btn text-red-400 hover:text-red-300">
        Logout
      </button>

      <router-link v-if="auth.role !== 'accountant'" to="/orders/new" class="btn-primary py-1.5 px-3 text-sm">
        + New Order
      </router-link>
    </div>
  </div>
</template>
