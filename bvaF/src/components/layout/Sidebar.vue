<script setup>
import { useAuthStore } from '@/stores/auth'
import { useServicesStore } from '@/stores/services'
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/services/api'

const auth = useAuthStore()
const servicesStore = useServicesStore()
const route = useRoute()
const router = useRouter()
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
  { name: 'Dashboard', path: '/dashboard', icon: 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z' },
  { name: 'Orders', path: '/orders', icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z' },
  { name: 'Cash Flow', path: '/cashflow', icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', roles: ['admin', 'accountant'] },
  { name: 'Reports', path: '/reports', icon: 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', roles: ['admin', 'accountant'] },
  { name: 'Services', path: '/services', icon: 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', roles: ['admin'] },
  { name: 'Users', path: '/users', icon: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', roles: ['admin'] },
  { name: 'Activity Log', path: '/activity', icon: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', roles: ['admin'] },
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
  <aside class="w-[260px] bg-[var(--color-sidebar)] flex flex-col h-full border-r border-[var(--color-border)] shrink-0">
    <!-- Header -->
    <div class="h-16 flex items-center px-6 border-b border-[var(--color-border)] shrink-0">
      <div class="w-8 h-8 bg-gradient-to-br from-teal-400 to-blue-500 rounded-full flex items-center justify-center mr-3">
        <span class="text-white font-bold text-sm">BVA</span>
      </div>
      <div>
        <h1 class="text-white font-bold text-[15px] leading-tight">Bureau Visa Alger</h1>
        <p class="text-[10px] text-gray-400 uppercase tracking-wider">Visa operations cockpit</p>
      </div>
    </div>

    <div class="flex-1 overflow-y-auto py-6 flex flex-col gap-8">
      <!-- Workspace -->
      <div class="px-3">
        <h2 class="px-3 text-[11px] font-semibold text-gray-500 uppercase tracking-widest mb-3">Workspace</h2>
        <nav class="space-y-1">
          <router-link
            v-for="item in filteredNavItems"
            :key="item.name"
            :to="item.path"
            class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors"
            :class="isActive(item.path) ? 'bg-[var(--color-sidebar-active)] text-white border-l-2 border-[var(--color-primary)]' : 'text-gray-400 hover:text-white hover:bg-white/5'"
          >
            <svg class="w-5 h-5 mr-3 opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
            </svg>
            {{ item.name }}
          </router-link>
        </nav>
      </div>

      <!-- Visa Lines (Admin only with percentages) -->
      <div class="px-3" v-if="auth.role === 'admin' && activeServices.length">
        <h2 class="px-3 text-[11px] font-semibold text-gray-500 uppercase tracking-widest mb-3">Visa Lines</h2>
        <div class="space-y-2">
          <div v-for="(service, idx) in activeServices" :key="service.id" class="px-3 py-2 rounded-lg hover:bg-white/5 transition-colors cursor-pointer">
            <div class="flex items-center justify-between mb-1.5">
              <div class="flex items-center text-sm text-gray-400">
                <div class="w-2 h-2 rounded-full mr-2.5" :class="serviceColors[idx % serviceColors.length]"></div>
                <span class="truncate">{{ service.name }}</span>
              </div>
              <span class="text-[11px] font-mono text-gray-500">{{ getServiceStat(service.id).count }} · {{ getServiceStat(service.id).percentage }}%</span>
            </div>
            <div class="w-full h-1 rounded-full bg-white/5 overflow-hidden">
              <div class="h-full rounded-full transition-all duration-500" :class="serviceBarColors[idx % serviceBarColors.length]" :style="{ width: getServiceStat(service.id).percentage + '%' }"></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- User Profile -->
    <div class="p-4 border-t border-[var(--color-border)] shrink-0">
      <div class="flex items-center">
        <div class="w-10 h-10 rounded-full bg-[var(--color-surface)] border border-white/10 flex items-center justify-center text-white font-medium mr-3">
          {{ auth.user?.name?.charAt(0)?.toUpperCase() || 'A' }}
        </div>
        <div class="flex-1 min-w-0">
          <p class="text-sm font-medium text-white truncate">{{ auth.user?.name || 'User' }}</p>
          <p class="text-xs text-gray-400 truncate capitalize">{{ auth.role || 'Guest' }}</p>
        </div>
        <button @click="handleLogout" class="text-gray-400 hover:text-red-400 transition-colors p-1" title="Logout">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
        </button>
      </div>
    </div>
  </aside>
</template>
