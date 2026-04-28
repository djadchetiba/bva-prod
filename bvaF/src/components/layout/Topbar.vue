<script setup>
import { useAuthStore } from '@/stores/auth'
import { useI18n } from '@/composables/useI18n'
import { useUiStore } from '@/stores/ui'
import { useRouter } from 'vue-router'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()
const { t } = useI18n()

const handleLogout = async () => {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="h-14 border-b border-[var(--color-border)] bg-[var(--color-background)] flex items-center justify-between px-4 md:px-6 shrink-0">
    <!-- Left side: hamburger + breadcrumb -->
    <div class="flex items-center gap-3">
      <!-- Hamburger menu (mobile only) -->
      <button @click="ui.sidebarOpen = !ui.sidebarOpen" class="lg:hidden w-9 h-9 flex items-center justify-center rounded-lg text-[var(--color-text-secondary)] hover:bg-white/10 transition-colors">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
      <span class="text-sm font-medium text-[var(--color-text-secondary)] hidden sm:inline">{{ auth.user?.name || t('common.user') }}</span>
      <span class="text-xs text-[var(--color-text-secondary)] opacity-50 hidden sm:inline">·</span>
      <span class="text-xs capitalize text-[var(--color-text-secondary)] hidden sm:inline">{{ t(`roles.${auth.role || 'guest'}`) }}</span>
    </div>

    <!-- Right side -->
    <div class="flex items-center gap-2 md:gap-3">
      <div class="flex items-center rounded-lg border border-[var(--color-border)] bg-white/5 p-0.5 md:p-1">
        <button
          class="px-2 py-1 text-[10px] md:text-xs rounded-md transition-colors"
          :class="ui.language === 'en' ? 'bg-[var(--color-primary)] text-slate-900' : 'text-[var(--color-text-secondary)]'"
          @click="ui.setLanguage('en')"
        >
          EN
        </button>
        <button
          class="px-2 py-1 text-[10px] md:text-xs rounded-md transition-colors"
          :class="ui.language === 'fr' ? 'bg-[var(--color-primary)] text-slate-900' : 'text-[var(--color-text-secondary)]'"
          @click="ui.setLanguage('fr')"
        >
          FR
        </button>
      </div>

      <button
        @click="ui.toggleDarkMode()"
        class="topbar-btn text-xs hidden sm:inline-flex"
      >
        {{ ui.darkMode ? `☀ ${t('topbar.light')}` : `☾ ${t('topbar.dark')}` }}
      </button>
      <!-- Mobile theme toggle (icon only) -->
      <button
        @click="ui.toggleDarkMode()"
        class="topbar-btn sm:hidden"
      >
        {{ ui.darkMode ? '☀' : '☾' }}
      </button>

      <div class="h-4 w-px bg-[var(--color-border)] hidden sm:block"></div>

      <button @click="handleLogout" class="topbar-btn text-red-400 hover:text-red-300 text-xs">
        <span class="hidden sm:inline">{{ t('topbar.logout') }}</span>
        <span class="sm:hidden">✕</span>
      </button>
    </div>
  </div>
</template>
