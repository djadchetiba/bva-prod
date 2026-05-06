<script setup>
import { useAuthStore } from '@/stores/auth'
import { useI18n } from '@/composables/useI18n'
import { useUiStore } from '@/stores/ui'
import { useServicesStore } from '@/stores/services'
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/services/api'

const auth = useAuthStore()
const ui = useUiStore()
const servicesStore = useServicesStore()
const route = useRoute()
const router = useRouter()
const { t } = useI18n()

const handleNavClick = () => {
  // Close sidebar on mobile after navigating
  if (window.innerWidth < 1024) {
    ui.sidebarOpen = false
  }
}
const serviceStats = ref([])

onMounted(async () => {
  if (servicesStore.services.length === 0) {
    servicesStore.fetchServices()
  }
  if (auth.role === 'admin') {
    try {
      const { data } = await api.get('/reports/services-breakdown')
      serviceStats.value = data || []
    } catch (e) { /* ignore */ }
  }
})

const navItems = [
  { name: 'nav.dashboard', path: '/dashboard', icon: 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z' },
  { name: 'nav.clients', path: '/orders', icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z' },
  { name: 'nav.agencies', path: '/agencies', icon: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', roles: ['admin', 'agent'] },
  { name: 'nav.cashflow', path: '/cashflow', icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', roles: ['admin', 'accountant'] },
  { name: 'nav.reports', path: '/reports', icon: 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', roles: ['admin', 'accountant'] },
  { name: 'nav.services', path: '/services', icon: 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', roles: ['admin'] },
  { name: 'nav.users', path: '/users', icon: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', roles: ['admin'] },
  { name: 'nav.activity', path: '/activity', icon: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', roles: ['admin'] },
]

const filteredNavItems = computed(() => {
  return navItems.filter(item => {
    if (!item.roles) return true
    return item.roles.includes(auth.role)
  })
})

const activeServices = computed(() => {
  return (servicesStore.services || []).filter(s => s.status === 'active')
})

const getServiceStat = (serviceId) => {
  return serviceStats.value.find(s => s.service_id === serviceId) || { count: 0, percentage: 0 }
}

const serviceColors = ['bg-blue-500', 'bg-purple-500', 'bg-amber-500', 'bg-red-500', 'bg-green-500', 'bg-pink-500', 'bg-cyan-500']
const serviceBarColors = ['bg-blue-400', 'bg-purple-400', 'bg-amber-400', 'bg-red-400', 'bg-green-400', 'bg-pink-400', 'bg-cyan-400']

const isActive = (path) => {
  if (path === '/dashboard') return route.path === '/dashboard'
  return route.path.startsWith(path)
}

const handleLogout = async () => {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="w-full h-full bg-[var(--color-sidebar)] flex flex-col overflow-hidden border-r border-[var(--color-border)]">
    <!-- Header -->
    <div class="h-14 flex items-center justify-between px-5 border-b border-[var(--color-border)] shrink-0">
      <div class="flex items-center">
        <img src="/logo.png" alt="BVA Logo" class="w-8 h-8 rounded-full object-cover mr-2.5 shrink-0" />
        <div class="overflow-hidden">
          <h1 class="text-[var(--color-text-primary)] font-semibold text-[13px] leading-tight truncate">Bureau Visa Alger</h1>
          <p class="text-[9px] text-[var(--color-text-secondary)] uppercase tracking-widest truncate">{{ t('nav.operations') }}</p>
        </div>
      </div>
      <!-- Close button (mobile only) -->
      <button @click="ui.sidebarOpen = false" class="lg:hidden w-8 h-8 flex items-center justify-center rounded text-[var(--color-text-secondary)] hover:bg-white/10">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
    </div>

    <div class="flex-1 overflow-y-auto py-4 flex flex-col gap-6 min-h-0">
      <!-- Workspace -->
      <div class="px-3">
        <h2 class="nav-section-label">{{ t('nav.menu') }}</h2>
        <nav class="space-y-0.5">
          <router-link
            v-for="item in filteredNavItems"
            :key="item.name"
            :to="item.path"
            class="block px-3 py-2 rounded text-[13px] font-medium transition-all duration-150"
            :class="isActive(item.path) ? 'nav-item-active' : 'nav-item-idle'"
            @click="handleNavClick"
          >
            {{ t(item.name) }}
          </router-link>
        </nav>
      </div>

      <!-- Visa Lines (Admin only with percentages) -->
      <div class="px-3 pb-4" v-if="auth.role === 'admin' && activeServices.length">
        <h2 class="nav-section-label">{{ t('nav.visaLines') }}</h2>
        <div class="space-y-1.5">
          <div v-for="(service, idx) in activeServices" :key="service.id" class="px-3 py-1.5 rounded hover:bg-white/5 transition-colors cursor-pointer">
            <div class="flex items-center justify-between mb-1">
              <div class="flex items-center text-[12px] text-[var(--color-text-secondary)]">
                <div class="w-1.5 h-1.5 rounded-sm mr-2" :class="serviceColors[idx % serviceColors.length]"></div>
                <span class="truncate">{{ service.name }}</span>
              </div>
              <span class="text-[10px] font-mono text-[var(--color-text-secondary)] opacity-60">{{ getServiceStat(service.id).percentage }}%</span>
            </div>
            <div class="w-full h-[3px] rounded-sm bg-white/5 overflow-hidden">
              <div class="h-full rounded-sm transition-all duration-500" :class="serviceBarColors[idx % serviceBarColors.length]" :style="{ width: getServiceStat(service.id).percentage + '%' }"></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- User Profile -->
    <div class="p-3 border-t border-[var(--color-border)] shrink-0">
      <div class="flex items-center">
        <div class="w-8 h-8 rounded bg-[var(--color-surface)] border border-[var(--color-border)] flex items-center justify-center text-[var(--color-text-primary)] font-semibold text-xs mr-2.5">
          {{ auth.user?.name?.charAt(0)?.toUpperCase() || 'A' }}
        </div>
        <div class="flex-1 min-w-0">
          <p class="text-[12px] font-medium text-[var(--color-text-primary)] truncate">{{ auth.user?.name || t('common.user') }}</p>
          <p class="text-[10px] text-[var(--color-text-secondary)] truncate capitalize">{{ t(`roles.${auth.role || 'guest'}`) }}</p>
        </div>
      </div>
    </div>
  </div>
</template>
