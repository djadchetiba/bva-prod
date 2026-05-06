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

const formatDate = (dateStr) => {
  if (!dateStr) return ''
  const d = new Date(dateStr)
  const day = String(d.getDate()).padStart(2, '0')
  const month = String(d.getMonth() + 1).padStart(2, '0')
  const year = d.getFullYear()
  return `${day}.${month}.${year}`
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

const countries = [
  { code: 'france', flag: '/assets/flags/france.png' },
  { code: 'italie', flag: '/assets/flags/italy.png' },
  { code: 'espagne', flag: '/assets/flags/spain.png' },
  { code: 'hollande', flag: '/assets/flags/holland.png' },
  { code: 'allemagne', flag: '/assets/flags/germany.png' },
  { code: 'belgique', flag: '/assets/flags/belgium.png' },
  { code: 'portugal', flag: '/assets/flags/portugal.png' },
  { code: 'malte', flag: '/assets/flags/malta.png' },
  { code: 'hongrie', flag: '/assets/flags/hangary.png' },
  { code: 'grèce', flag: '/assets/flags/greece.png' },
  { code: 'suisse', flag: '/assets/flags/swizeralnd.png' },
  { code: 'uk', flag: '/assets/flags/uk.png' },
  { code: 'canada', flag: '/assets/flags/canada.png' },
  { code: 'usa', flag: '/assets/flags/usa.png' },
  { code: 'china', flag: '/assets/flags/china.png' },
  { code: 'malaysia', flag: '/assets/flags/malaysia.png' },
  { code: 'autriche', flag: '/assets/flags/austria.png' },
  { code: 'azerbaïdjan', flag: '/assets/flags/azerbaijan.png' },
  { code: 'croatie', flag: '/assets/flags/croatia.png' },
  { code: 'tchéquie', flag: '/assets/flags/czech.png' },
  { code: 'danemark', flag: '/assets/flags/denmark.png' },
  { code: 'égypte', flag: '/assets/flags/egypt.png' },
  { code: 'finlande', flag: '/assets/flags/finland.png' },
  { code: 'inde', flag: '/assets/flags/india.png' },
  { code: 'indonésie', flag: '/assets/flags/indonesia.png' },
  { code: 'iran', flag: '/assets/flags/iran.png' },
  { code: 'japon', flag: '/assets/flags/japan.png' },
  { code: 'qatar', flag: '/assets/flags/qatar.png' },
  { code: 'arabie_saoudite', flag: '/assets/flags/saudia.png' },
  { code: 'singapour', flag: '/assets/flags/singaoore.png' },
  { code: 'slovénie', flag: '/assets/flags/slovenia.png' },
  { code: 'afrique_du_sud', flag: '/assets/flags/southafrica.png' },
  { code: 'corée_du_sud', flag: '/assets/flags/southkorea.png' },
  { code: 'suède', flag: '/assets/flags/swenden.png' },
  { code: 'tanzanie', flag: '/assets/flags/tanzania.png' },
  { code: 'thaïlande', flag: '/assets/flags/thailand.png' },
  { code: 'turquie', flag: '/assets/flags/turkey.png' },
  { code: 'vietnam', flag: '/assets/flags/vietnam.png' },
  { code: 'ouzbékistan', flag: '/assets/flags/uzepakistan.png' }
]

const getCountryInfo = (countryCode) => {
  if (!countryCode) return null
  return countries.find(country => country.code === countryCode.toLowerCase())
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      
      <!-- Hero Card (Admin Only) -->
      <div v-if="auth.role === 'admin'" class="relative overflow-hidden rounded-lg bg-gradient-to-r from-[var(--color-surface)] to-[var(--color-surface-2)] border border-[var(--color-border)] p-5 md:p-8 shadow-lg">
        <div class="absolute top-0 right-0 -mt-4 -mr-4 w-32 h-32 bg-[var(--color-primary)] opacity-10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
          <div>
            <h2 class="page-title mb-2">{{ t('dashboard.welcomeBack', { name: auth.user?.name || t('roles.agent') }) }}</h2>
            <p class="page-subtitle">{{ t('dashboard.agencyToday') }}</p>
          </div>
          <div class="flex items-center gap-6">
            <div v-if="auth.role !== 'agent'" class="text-right">
              <p class="text-[11px] text-[var(--color-text-secondary)] uppercase tracking-wider font-bold mb-1">{{ t('dashboard.todaysIn') }}</p>
              <p class="text-2xl font-bold uppercase text-green-400">+{{ formatCurrency(todayCashIn) }}</p>
            </div>
            <div v-if="auth.role !== 'agent'" class="w-px h-12 bg-[var(--color-border)]"></div>
            <div class="text-right">
              <p class="text-[11px] text-[var(--color-text-secondary)] uppercase tracking-wider font-bold mb-1">{{ t('dashboard.openFiles') }}</p>
              <p class="text-2xl font-bold text-[var(--color-text-primary)]">{{ stats.openFiles }}</p>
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
          <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg p-5 shadow-sm">
            <p class="kpi-label">{{ t('dashboard.totalOrders') }}</p>
            <p class="kpi-value">{{ stats.totalOrders }}</p>
          </div>

          <!-- Cash In Card -->
          <div v-if="auth.role !== 'agent'" class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg p-5 shadow-sm">
            <p class="kpi-label">{{ t('dashboard.cashIn') }}</p>
            <p class="kpi-value uppercase text-green-400">{{ formatCurrency(stats.cashIn) }}</p>
          </div>

          <!-- Cash Out Card -->
          <div v-if="auth.role !== 'agent'" class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg p-5 shadow-sm">
            <p class="kpi-label">{{ t('dashboard.cashOut') }}</p>
            <p class="kpi-value uppercase text-red-400">{{ formatCurrency(stats.cashOut) }}</p>
          </div>

          <!-- Net Balance Card -->
          <div v-if="auth.role !== 'agent'" class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg p-5 shadow-sm">
            <p class="kpi-label">{{ t('dashboard.netBalance') }}</p>
            <p class="kpi-value uppercase text-[var(--color-primary)]">{{ formatCurrency(stats.netBalance) }}</p>
          </div>
        </div>
      </div>

      <!-- Main Content Area -->
      <div>
        <!-- Latest Orders (full width) -->
        <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg shadow-sm flex flex-col overflow-hidden">
          <div class="p-6 border-b border-[var(--color-border)] flex justify-between items-center">
            <h3 class="text-lg font-bold text-[var(--color-text-primary)]">{{ t('dashboard.latestClients') }}</h3>
            <router-link to="/orders" class="text-sm text-[var(--color-primary)] hover:opacity-80 font-semibold">{{ t('common.viewAll') }}</router-link>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[500px]">
              <thead>
                <tr>
                  <th class="table-header text-left">{{ t('dashboard.client') }}</th>
                  <th class="table-header text-left">{{ t('dashboard.service') }}</th>
                  <th class="table-header text-left">{{ t('dashboard.amount') }}</th>
                  <th class="table-header text-left">{{ t('dashboard.status') }}</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-[var(--color-border)]">
                <tr v-for="order in latestOrders" :key="order.id" class="hover:bg-white/[0.02] transition-colors">
                  <td class="table-cell">
                    <router-link v-if="auth.role !== 'accountant'" :to="`/orders/${order.id}`" class="font-bold uppercase text-[15px] text-[var(--color-primary)] hover:opacity-80">{{ getMainClient(order) }}</router-link>
                    <span v-else class="font-bold uppercase text-[15px] text-[var(--color-primary)]">{{ getMainClient(order) }}</span>
                  </td>
                  <td class="table-cell">
                    <span class="flex items-center gap-2.5">
                      <img 
                        v-if="order.service?.name && getCountryInfo(order.service.name)" 
                        :src="getCountryInfo(order.service.name).flag" 
                        :alt="t(`countries.${order.service.name.toLowerCase()}`)"
                        class="w-8 h-8 rounded-full object-cover border border-[var(--color-border)] flex-shrink-0"
                      />
                      <div v-else class="w-8 h-8 rounded-full bg-[var(--color-primary)]/10 flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-[var(--color-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                      </div>
                      <div class="flex flex-col items-start justify-center text-left">
                        <span v-if="order.service && order.service.name" class="text-sm font-bold uppercase tracking-wide text-[var(--color-text-primary)] leading-tight text-left">
                          {{ t(`countries.${order.service.name.toLowerCase()}`) || order.service.name }}
                        </span>
                        <span v-else class="text-sm font-bold uppercase tracking-wide text-[var(--color-text-primary)] leading-tight text-left">{{ t('common.unknown') }}</span>
                        
                        <span v-if="order.selected_sub_services && order.selected_sub_services.length > 0" 
                              class="text-[10px] text-[var(--color-text-secondary)] mt-0.5 truncate max-w-[250px] w-full text-left uppercase tracking-wider font-semibold" 
                              :title="typeof order.selected_sub_services[0] === 'string' ? order.selected_sub_services[0] : `${order.selected_sub_services[0].name} (Qty: ${order.selected_sub_services[0].quantity || 1})`">
                          {{ typeof order.selected_sub_services[0] === 'string' ? order.selected_sub_services[0] : `${order.selected_sub_services[0].name}${order.selected_sub_services[0].quantity > 1 ? ' × ' + order.selected_sub_services[0].quantity : ''}` }}
                        </span>
                      </div>
                    </span>
                  </td>
                  <td class="table-cell">
                    <span class="font-bold uppercase text-[15px] text-[var(--color-text-primary)]">{{ formatCurrency(order.total_amount) }}</span>
                  </td>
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


      </div>
    </div>
  </MainLayout>
</template>
