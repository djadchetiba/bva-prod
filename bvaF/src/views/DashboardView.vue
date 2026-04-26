<script setup>
import MainLayout from '@/components/layout/MainLayout.vue'
import { useAuthStore } from '@/stores/auth'
import { ref, onMounted, watch } from 'vue'
import api from '@/services/api'

const auth = useAuthStore()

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
  if (status === 'no_payment') return 'PENDING'
  if (!status) return ''
  return status.toUpperCase()
}

const getMainClient = (order) => {
  if (!order.order_members || order.order_members.length === 0) return 'Unknown'
  const main = order.order_members.find(m => m.is_main) || order.order_members[0]
  return `${main.first_name} ${main.last_name}`
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      
      <!-- Hero Card -->
      <div class="relative overflow-hidden rounded-lg bg-gradient-to-r from-[var(--color-surface)] to-[var(--color-surface-2)] border border-white/10 p-8 shadow-lg">
        <div class="absolute top-0 right-0 -mt-4 -mr-4 w-32 h-32 bg-[var(--color-primary)] opacity-10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
          <div>
            <h2 class="page-title mb-2">Welcome back, {{ auth.user?.name || 'Agent' }}</h2>
            <p class="page-subtitle">Here's what's happening with your agency today.</p>
          </div>
          <div class="flex items-center gap-6">
            <div v-if="auth.role !== 'agent'" class="text-right">
              <p class="text-sm text-gray-400 uppercase tracking-wider mb-1">Today's In</p>
              <p class="text-2xl font-bold text-green-400">+{{ formatCurrency(todayCashIn) }}</p>
            </div>
            <div v-if="auth.role !== 'agent'" class="w-px h-12 bg-white/10"></div>
            <div class="text-right">
              <p class="text-sm text-gray-400 uppercase tracking-wider mb-1">Open Files</p>
              <p class="text-2xl font-bold text-white">{{ stats.openFiles }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Stat Cards -->
      <div>
        <div class="flex items-center justify-between mb-4">
          <h3 class="card-heading">Overview</h3>
          <select v-model="period" class="input-base !w-40 ml-4 text-sm py-1.5 appearance-none cursor-pointer">
            <option value="all_time">All Time</option>
            <option value="daily">Today</option>
            <option value="weekly">This Week</option>
            <option value="monthly">This Month</option>
            <option value="yearly">This Year</option>
          </select>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
          <!-- Total Orders Card -->
          <div class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg p-5 shadow-sm">
            <p class="text-[10px] font-bold text-gray-500 dark:text-gray-400 tracking-wider uppercase mb-1">Total Orders</p>
            <p class="text-3xl font-bold text-[var(--color-text-primary)]">{{ stats.totalOrders }}</p>
            <div class="mt-4 flex items-center text-[11px] font-medium" v-if="period !== 'all_time'">
              <span class="px-1.5 py-0.5 rounded" :class="stats.trends?.orders >= 0 ? 'bg-teal-500/10 text-teal-500 dark:text-teal-400' : 'bg-red-500/10 text-red-500 dark:text-red-400'">
                {{ stats.trends?.orders > 0 ? '+' : '' }}{{ stats.trends?.orders || 0 }}%
              </span>
              <span class="text-gray-500 ml-2">vs previous period</span>
            </div>
          </div>

          <!-- Cash In Card -->
          <div v-if="auth.role !== 'agent'" class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg p-5 shadow-sm">
            <p class="text-[10px] font-bold text-gray-500 dark:text-gray-400 tracking-wider uppercase mb-1">Cash In</p>
            <p class="text-3xl font-bold text-green-500 dark:text-green-400">{{ formatCurrency(stats.cashIn) }}</p>
            <div class="mt-4 flex items-center text-[11px] font-medium" v-if="period !== 'all_time'">
              <span class="px-1.5 py-0.5 rounded" :class="stats.trends?.cash_in >= 0 ? 'bg-teal-500/10 text-teal-500 dark:text-teal-400' : 'bg-red-500/10 text-red-500 dark:text-red-400'">
                {{ stats.trends?.cash_in > 0 ? '+' : '' }}{{ stats.trends?.cash_in || 0 }}%
              </span>
              <span class="text-gray-500 ml-2">vs previous period</span>
            </div>
          </div>

          <!-- Cash Out Card -->
          <div v-if="auth.role !== 'agent'" class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg p-5 shadow-sm">
            <p class="text-[10px] font-bold text-gray-500 dark:text-gray-400 tracking-wider uppercase mb-1">Cash Out</p>
            <p class="text-3xl font-bold text-red-500 dark:text-red-400">{{ formatCurrency(stats.cashOut) }}</p>
            <div class="mt-4 flex items-center text-[11px] font-medium" v-if="period !== 'all_time'">
              <span class="px-1.5 py-0.5 rounded" :class="stats.trends?.cash_out >= 0 ? 'bg-red-500/10 text-red-500 dark:text-red-400' : 'bg-teal-500/10 text-teal-500 dark:text-teal-400'">
                {{ stats.trends?.cash_out > 0 ? '+' : '' }}{{ stats.trends?.cash_out || 0 }}%
              </span>
              <span class="text-gray-500 ml-2">vs previous period</span>
            </div>
          </div>

          <!-- Net Balance Card -->
          <div v-if="auth.role !== 'agent'" class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg p-5 shadow-sm">
            <p class="text-[10px] font-bold text-gray-500 dark:text-gray-400 tracking-wider uppercase mb-1">Net Balance</p>
            <p class="text-3xl font-bold text-[var(--color-primary)]">{{ formatCurrency(stats.netBalance) }}</p>
            <div class="mt-4 flex items-center text-[11px] font-medium" v-if="period !== 'all_time'">
              <span class="px-1.5 py-0.5 rounded" :class="stats.trends?.net_balance >= 0 ? 'bg-teal-500/10 text-teal-500 dark:text-teal-400' : 'bg-red-500/10 text-red-500 dark:text-red-400'">
                {{ stats.trends?.net_balance > 0 ? '+' : '' }}{{ stats.trends?.net_balance || 0 }}%
              </span>
              <span class="text-gray-500 ml-2">vs previous period</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Main Content Area -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Latest Orders (span 2) -->
        <div class="lg:col-span-2 bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg shadow-sm flex flex-col overflow-hidden">
          <div class="p-6 border-b border-gray-100 dark:border-[#1e293b] flex justify-between items-center">
            <h3 class="text-lg font-bold text-[var(--color-text-primary)]">Latest Orders</h3>
            <router-link to="/orders" class="text-sm text-[var(--color-primary)] dark:text-teal-400 hover:opacity-80 font-medium">View all</router-link>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr>
                  <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">Client</th>
                  <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">Service</th>
                  <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">Amount</th>
                  <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-[#1e293b]/50">
                <tr v-for="order in latestOrders" :key="order.id" class="hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors">
                  <td class="px-6 py-4 text-sm font-medium text-[var(--color-primary)] dark:text-teal-400">
                    <router-link :to="`/orders/${order.id}`">{{ getMainClient(order) }}</router-link>
                  </td>
                  <td class="px-6 py-4 text-sm">
                    <span class="flex items-center text-[var(--color-text-secondary)]">
                      <div class="w-1.5 h-1.5 rounded-full bg-blue-500 mr-2"></div>
                      {{ order.service ? order.service.name : 'Unknown' }}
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

        <!-- Weekly Chart (Placeholder for now) -->
        <div v-if="auth.role !== 'agent'" class="card-base flex flex-col">
          <div class="flex justify-between items-center mb-6">
            <h3 class="text-lg font-bold text-white">Cash Flow</h3>
            <select class="bg-white/5 border border-white/10 rounded text-xs text-gray-300 py-1 px-2 focus:outline-none">
              <option>This Week</option>
              <option>Last Week</option>
            </select>
          </div>
          <div class="flex-1 min-h-[250px] relative rounded-lg border border-white/5 bg-white/[0.02] flex items-center justify-center overflow-hidden">
            <!-- Decorative bars representing a chart -->
            <div class="absolute inset-0 p-4 flex items-end justify-between gap-2 opacity-50">
              <div class="w-full flex justify-center gap-1 group">
                <div class="w-4 bg-green-500/60 rounded-t-sm h-[40%] group-hover:bg-green-400 transition-colors"></div>
                <div class="w-4 bg-red-500/60 rounded-t-sm h-[20%] group-hover:bg-red-400 transition-colors"></div>
              </div>
              <div class="w-full flex justify-center gap-1 group">
                <div class="w-4 bg-green-500/60 rounded-t-sm h-[60%] group-hover:bg-green-400 transition-colors"></div>
                <div class="w-4 bg-red-500/60 rounded-t-sm h-[10%] group-hover:bg-red-400 transition-colors"></div>
              </div>
              <div class="w-full flex justify-center gap-1 group">
                <div class="w-4 bg-green-500/60 rounded-t-sm h-[30%] group-hover:bg-green-400 transition-colors"></div>
                <div class="w-4 bg-red-500/60 rounded-t-sm h-[30%] group-hover:bg-red-400 transition-colors"></div>
              </div>
              <div class="w-full flex justify-center gap-1 group">
                <div class="w-4 bg-green-500/60 rounded-t-sm h-[80%] group-hover:bg-green-400 transition-colors"></div>
                <div class="w-4 bg-red-500/60 rounded-t-sm h-[40%] group-hover:bg-red-400 transition-colors"></div>
              </div>
              <div class="w-full flex justify-center gap-1 group">
                <div class="w-4 bg-green-500/60 rounded-t-sm h-[50%] group-hover:bg-green-400 transition-colors"></div>
                <div class="w-4 bg-red-500/60 rounded-t-sm h-[15%] group-hover:bg-red-400 transition-colors"></div>
              </div>
            </div>
            <div class="relative z-10 text-center">
              <p class="text-sm text-gray-400 font-medium bg-[var(--color-surface)] px-3 py-1 rounded-full border border-white/10 shadow-lg">Chart component ready for integration</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>
