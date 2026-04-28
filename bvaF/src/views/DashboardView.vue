<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import { useAuthStore } from '@/stores/auth'
import { ref, onMounted, watch } from 'vue'
import api from '@/services/api'

const auth = useAuthStore()
const { locale, t } = useI18n()

const stats = ref({
  totalOrders: 0,
  cashIn: 0,
  cashOut: 0,
  netBalance: 0,
  openFiles: 0,
  trends: {}
})

const latestOrders = ref([])
const todayCashIn = ref(0)
const loading = ref(true)
const period = ref('all_time')

const fetchDashboardData = async () => {
  loading.value = true
  try {
    const { data } = await api.get('/dashboard', { params: { period: period.value } })
    stats.value.totalOrders = data.total_orders || 0
    stats.value.cashIn = data.cash_in || 0
    stats.value.cashOut = data.cash_out || 0
    stats.value.netBalance = (data.cash_in || 0) - (data.cash_out || 0)
    stats.value.openFiles = data.open_files || 0
    stats.value.trends = data.trends || {}
    latestOrders.value = data.latest_orders || []
    todayCashIn.value = data.today_cash_in || 0
  } catch (err) {
    console.error('Failed to load dashboard data', err)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchDashboardData()
})

watch(period, () => {
  fetchDashboardData()
})

const formatCurrency = (amount) => {
  return Math.round(amount || 0) + ' DZD'
}

const getStatusClass = (status) => {
  const map = {
    paid: 'bg-green-500/10 text-green-400 border border-green-500/20',
    deposit: 'bg-amber-500/10 text-amber-400 border border-amber-500/20',
    no_payment: 'bg-gray-500/10 text-gray-300 border border-gray-500/20',
    canceled: 'bg-red-500/10 text-red-400 border border-red-500/20'
  }
  return map[status] || map.no_payment
}

const formatStatus = (status) => {
  if (!status) return ''
  return t(`status.${status}`)
}

const getMainClient = (order) => {
  if (!order.order_members || order.order_members.length === 0) return t('common.unknown')
  const main = order.order_members.find(m => m.is_main) || order.order_members[0]
  return `${main.first_name} ${main.last_name}`
}

const periodLabel = (value) => {
  const map = {
    all_time: t('common.allTime'),
    daily: t('common.today'),
    weekly: t('common.thisWeek'),
    monthly: t('common.thisMonth'),
    yearly: t('common.thisYear'),
  }
  return map[value]
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      
      <!-- Hero Card (Admin Only) -->
      <div v-if="auth.role === 'admin'" class="relative overflow-hidden rounded-lg bg-gradient-to-r from-[var(--color-surface)] to-[var(--color-surface-2)] border border-white/10 p-5 md:p-8 shadow-lg">
        <div class="absolute top-0 right-0 -mt-4 -mr-4 w-32 h-32 bg-[var(--color-primary)] opacity-10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
          <div>
            <h2 class="page-title mb-2">{{ t('dashboard.welcomeBack', { name: auth.user?.name || t('roles.agent') }) }}</h2>
            <p class="page-subtitle">{{ t('dashboard.agencyToday') }}</p>
          </div>
          <div class="flex items-center gap-6">
            <div v-if="auth.role !== 'agent'" class="text-right">
              <p class="text-sm text-gray-400 uppercase tracking-wider mb-1">{{ t('dashboard.todaysIn') }}</p>
              <p class="text-2xl font-bold text-green-400">+{{ formatCurrency(todayCashIn) }}</p>
            </div>
            <div v-if="auth.role !== 'agent'" class="w-px h-12 bg-white/10"></div>
            <div class="text-right">
              <p class="text-sm text-gray-400 uppercase tracking-wider mb-1">{{ t('dashboard.openFiles') }}</p>
              <p class="text-2xl font-bold text-white">{{ stats.openFiles }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Stat Cards -->
      <div>
        <div class="flex items-center justify-between mb-4">
          <h3 class="card-heading">{{ t('dashboard.overview') }}</h3>
          <select v-model="period" class="input-base !w-32 md:!w-40 ml-4 text-sm py-1.5 appearance-none cursor-pointer">
            <option value="all_time">{{ periodLabel('all_time') }}</option>
            <option value="daily">{{ periodLabel('daily') }}</option>
            <option value="weekly">{{ periodLabel('weekly') }}</option>
            <option value="monthly">{{ periodLabel('monthly') }}</option>
            <option value="yearly">{{ periodLabel('yearly') }}</option>
          </select>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-6">
          <!-- Total Orders Card -->
          <div class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg p-5 shadow-sm">
            <p class="text-[10px] font-bold text-gray-500 dark:text-gray-400 tracking-wider uppercase mb-1">{{ t('dashboard.totalOrders') }}</p>
            <p class="text-xl md:text-3xl font-bold text-[var(--color-text-primary)]">{{ stats.totalOrders }}</p>
          </div>

          <!-- Cash In Card -->
          <div v-if="auth.role !== 'agent'" class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg p-5 shadow-sm">
            <p class="text-[10px] font-bold text-gray-500 dark:text-gray-400 tracking-wider uppercase mb-1">{{ t('dashboard.cashIn') }}</p>
            <p class="text-xl md:text-3xl font-bold text-green-500 dark:text-green-400">{{ formatCurrency(stats.cashIn) }}</p>
          </div>

          <!-- Cash Out Card -->
          <div v-if="auth.role !== 'agent'" class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg p-5 shadow-sm">
            <p class="text-[10px] font-bold text-gray-500 dark:text-gray-400 tracking-wider uppercase mb-1">{{ t('dashboard.cashOut') }}</p>
            <p class="text-xl md:text-3xl font-bold text-red-500 dark:text-red-400">{{ formatCurrency(stats.cashOut) }}</p>
          </div>

          <!-- Net Balance Card -->
          <div v-if="auth.role !== 'agent'" class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg p-5 shadow-sm">
            <p class="text-[10px] font-bold text-gray-500 dark:text-gray-400 tracking-wider uppercase mb-1">{{ t('dashboard.netBalance') }}</p>
            <p class="text-xl md:text-3xl font-bold text-[var(--color-primary)]">{{ formatCurrency(stats.netBalance) }}</p>
          </div>
        </div>
      </div>

      <!-- Main Content Area -->
      <div>
        <!-- Latest Orders (full width) -->
        <div class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg shadow-sm flex flex-col overflow-hidden">
          <div class="p-6 border-b border-gray-100 dark:border-[#1e293b] flex justify-between items-center">
            <h3 class="text-lg font-bold text-[var(--color-text-primary)]">{{ t('dashboard.latestOrders') }}</h3>
            <router-link to="/orders" class="text-sm text-[var(--color-primary)] dark:text-teal-400 hover:opacity-80 font-medium">{{ t('common.viewAll') }}</router-link>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[500px]">
              <thead>
                <tr>
                  <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4 text-left">{{ t('dashboard.client') }}</th>
                  <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4 text-left">{{ t('dashboard.service') }}</th>
                  <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4 text-left">{{ t('dashboard.amount') }}</th>
                  <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4 text-left">{{ t('dashboard.status') }}</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-[#1e293b]/50">
                <tr v-for="order in latestOrders" :key="order.id" class="hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors">
                  <td class="px-6 py-4 text-sm font-medium text-[var(--color-primary)] dark:text-teal-400">
                    <router-link v-if="auth.role !== 'accountant'" :to="`/orders/${order.id}`">{{ getMainClient(order) }}</router-link>
                    <span v-else>{{ getMainClient(order) }}</span>
                  </td>
                  <td class="px-6 py-4 text-sm">
                    <span class="flex items-center text-[var(--color-text-secondary)]">
                      <div class="w-1.5 h-1.5 rounded-full bg-blue-500 mr-2"></div>
                      {{ order.service ? order.service.name : t('common.unknown') }}
                    </span>
                  </td>
                  <td class="px-6 py-4 text-sm font-medium text-[var(--color-text-primary)]">{{ formatCurrency(order.total_amount) }}</td>
                  <td class="px-6 py-4 text-sm">
                    <span class="badge" :class="getStatusClass(order.payment_status)">
                      {{ formatStatus(order.payment_status) }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>


      </div>
    </div>
  </MainLayout>
</template>
