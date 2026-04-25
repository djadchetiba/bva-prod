<script setup>
import MainLayout from '@/components/layout/MainLayout.vue'
import { useAuthStore } from '@/stores/auth'
import { ref, onMounted } from 'vue'
import api from '@/services/api'

const auth = useAuthStore()

const stats = ref({
  totalOrders: 0,
  cashIn: 0,
  cashOut: 0,
  netBalance: 0,
  openFiles: 0,
})

const latestOrders = ref([])
const todayCashIn = ref(0)
const loading = ref(true)

onMounted(async () => {
  try {
    const { data } = await api.get('/dashboard')
    stats.value.totalOrders = data.total_orders || 0
    stats.value.cashIn = data.today_cash_in || 0 // Assuming backend returns total or today depending on structure
    stats.value.cashOut = data.today_cash_out || 0
    stats.value.netBalance = (data.today_cash_in || 0) - (data.today_cash_out || 0)
    stats.value.openFiles = data.open_files || 0
    latestOrders.value = data.latest_orders || []
    todayCashIn.value = data.today_cash_in || 0
  } catch (err) {
    console.error('Failed to load dashboard data', err)
  } finally {
    loading.value = false
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('fr-DZ', { style: 'currency', currency: 'DZD' }).format(amount || 0)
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
      <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[var(--color-surface)] to-[var(--color-surface-2)] border border-white/10 p-8 shadow-lg">
        <div class="absolute top-0 right-0 -mt-4 -mr-4 w-32 h-32 bg-[var(--color-primary)] opacity-10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
          <div>
            <h2 class="text-2xl font-bold text-white mb-2">Welcome back, {{ auth.user?.name || 'Agent' }}</h2>
            <p class="text-gray-400">Here's what's happening with your agency today.</p>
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
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="card-base relative overflow-hidden group">
          <div class="absolute inset-0 bg-gradient-to-br from-white/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
          <p class="text-sm text-gray-400 uppercase tracking-wider font-medium mb-1">Total Orders</p>
          <p class="text-3xl font-bold text-white">{{ stats.totalOrders }}</p>
          <div class="mt-4 flex items-center text-sm">
            <span class="text-green-400 flex items-center"><svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg> 12%</span>
            <span class="text-gray-500 ml-2">vs last month</span>
          </div>
        </div>

        <div v-if="auth.role !== 'agent'" class="card-base relative overflow-hidden group">
          <div class="absolute inset-0 bg-gradient-to-br from-green-500/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
          <p class="text-sm text-gray-400 uppercase tracking-wider font-medium mb-1">Cash In</p>
          <p class="text-3xl font-bold text-green-400">{{ formatCurrency(stats.cashIn) }}</p>
          <div class="mt-4 flex items-center text-sm">
            <span class="text-green-400 flex items-center"><svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg> 8%</span>
            <span class="text-gray-500 ml-2">vs last month</span>
          </div>
        </div>

        <div v-if="auth.role !== 'agent'" class="card-base relative overflow-hidden group">
          <div class="absolute inset-0 bg-gradient-to-br from-red-500/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
          <p class="text-sm text-gray-400 uppercase tracking-wider font-medium mb-1">Cash Out</p>
          <p class="text-3xl font-bold text-red-400">{{ formatCurrency(stats.cashOut) }}</p>
          <div class="mt-4 flex items-center text-sm">
            <span class="text-red-400 flex items-center"><svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6" /></svg> 3%</span>
            <span class="text-gray-500 ml-2">vs last month</span>
          </div>
        </div>

        <div v-if="auth.role !== 'agent'" class="card-base relative overflow-hidden group">
          <div class="absolute inset-0 bg-gradient-to-br from-[var(--color-primary)]/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
          <p class="text-sm text-gray-400 uppercase tracking-wider font-medium mb-1">Net Balance</p>
          <p class="text-3xl font-bold text-[var(--color-primary)]">{{ formatCurrency(stats.netBalance) }}</p>
          <div class="mt-4 flex items-center text-sm">
            <span class="text-green-400 flex items-center"><svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg> 15%</span>
            <span class="text-gray-500 ml-2">vs last month</span>
          </div>
        </div>
      </div>

      <!-- Main Content Area -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Latest Orders (span 2) -->
        <div class="lg:col-span-2 card-base p-0 overflow-hidden flex flex-col">
          <div class="p-6 border-b border-white/5 flex justify-between items-center">
            <h3 class="text-lg font-bold text-white">Latest Orders</h3>
            <router-link to="/orders" class="text-sm text-[var(--color-primary)] hover:text-teal-300 font-medium">View all</router-link>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr>
                  <th class="table-header">Reference</th>
                  <th class="table-header">Client</th>
                  <th class="table-header">Service</th>
                  <th class="table-header">Amount</th>
                  <th class="table-header">Status</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="order in latestOrders" :key="order.id" class="table-row">
                  <td class="table-cell font-medium text-[var(--color-primary)]">
                    <router-link :to="`/orders/${order.id}`">{{ order.reference || order.id }}</router-link>
                  </td>
                  <td class="table-cell text-[var(--color-text-primary)]">{{ getMainClient(order) }}</td>
                  <td class="table-cell">
                    <span class="flex items-center text-[var(--color-text-secondary)]">
                      <div class="w-1.5 h-1.5 rounded-full bg-blue-500 mr-2"></div>
                      {{ order.service ? order.service.name : 'Unknown' }}
                    </span>
                  </td>
                  <td class="table-cell font-medium text-[var(--color-text-primary)]">{{ formatCurrency(order.total_amount) }}</td>
                  <td class="table-cell">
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
