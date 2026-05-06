<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed, watch } from 'vue'
import { useOrdersStore } from '@/stores/orders'
import { useAuthStore } from '@/stores/auth'
import { useRoute } from 'vue-router'
import PaginationBar from '@/components/PaginationBar.vue'

const ordersStore = useOrdersStore()
const auth = useAuthStore()
const route = useRoute()
const { locale, t } = useI18n()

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
  const normalized = countryCode.trim().toLowerCase().replace('visa ', '')
  return countries.find(country => 
    country.code.includes(normalized) || 
    normalized.includes(country.code) ||
    country.flag.includes(normalized)
  )
}

const filters = ref({
  payment_status: 'all',
  search: ''
})

const tabs = ['all', 'paid', 'deposit', 'pending', 'canceled']

const fetchOrders = async (page = 1) => {
  const params = { page }
  if (filters.value.payment_status !== 'all') {
    params.payment_status = filters.value.payment_status
    if (params.payment_status === 'pending') params.payment_status = 'no_payment'
  }
  await ordersStore.fetchOrders(params)
}

onMounted(() => {
  // Read search from URL query if navigated from topbar
  if (route.query.search) {
    filters.value.search = route.query.search
  }
  fetchOrders()
})

watch(() => filters.value.payment_status, () => {
  fetchOrders(1)
})

const filteredOrders = computed(() => {
  let list = ordersStore.orders || []
  if (filters.value.search) {
    const s = filters.value.search.toLowerCase()
    list = list.filter(o => 
      String(o.id).toLowerCase().includes(s) || 
      (o.agent && o.agent.name && o.agent.name.toLowerCase().includes(s)) ||
      (o.service && o.service.name && o.service.name.toLowerCase().includes(s)) ||
      o.order_members?.some(m => `${m.first_name} ${m.last_name}`.toLowerCase().includes(s))
    )
  }
  return list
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

const getProcessingStatusClass = (status) => {
  const map = {
    pending: 'bg-blue-500/10 text-blue-400 border border-blue-500/20',
    completed: 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20',
    canceled: 'bg-red-500/10 text-red-400 border border-red-500/20',
  }
  return map[status] || map.pending
}

const formatProcessingStatus = (status) => {
  if (!status) return t('status.processing_pending')
  return t(`status.processing_${status}`)
}

const getMainClient = (order) => {
  if (!order.order_members || order.order_members.length === 0) return t('common.unknown')
  const main = order.order_members.find(m => m.is_main) || order.order_members[0]
  return `${main.first_name} ${main.last_name}`
}

const onPageChange = (page) => {
  fetchOrders(page)
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <!-- Header Area -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h2 class="page-title">{{ t('clients.title') }}</h2>
          <p class="page-subtitle mt-1">{{ t('clients.subtitle') }}</p>
        </div>
        <div class="flex items-center gap-3">
          <router-link v-if="auth.role !== 'accountant'" to="/orders/new" class="btn-primary flex items-center gap-2">{{ t('clients.newClient') }}
          </router-link>
        </div>
      </div>

      <!-- Filters & Tabs -->
      <div class="card-base p-0 flex flex-col sm:flex-row sm:items-center justify-between border-b-0 rounded-b-none">
        <div class="flex overflow-x-auto p-2">
          <button
            v-for="tab in tabs"
            :key="tab"
            @click="filters.payment_status = tab"
            class="px-4 py-2 rounded-lg text-sm font-medium transition-colors whitespace-nowrap"
            :class="filters.payment_status === tab ? 'bg-[var(--color-primary)]/10 text-[var(--color-text-primary)] font-semibold' : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] hover:bg-white/5'"
          >
            {{ t(`clients.tabs.${tab}`) }}
          </button>
        </div>
        <div class="p-3 border-t border-[var(--color-border)] sm:border-t-0 sm:border-l sm:w-72">
          <div class="relative">
            <input type="text" v-model="filters.search" :placeholder="t('clients.searchPlaceholder')" class="input-base h-9 text-sm px-3" />
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="card-base p-0 overflow-hidden rounded-t-none border-t-0">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse min-w-[700px]">
            <thead>
              <tr>
                <th class="table-header text-left">CLIENT</th>
                <th class="table-header text-left">SERVICE</th>
                <th class="table-header text-left">AGENT</th>
                <th class="table-header text-left">PROCESSING STATUS</th>
                <th class="table-header text-left">PAYMENT STATUS</th>
                <th class="table-header text-right">REMAIN AMOUNT</th>
                <th class="table-header text-right">DATE</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in filteredOrders" :key="order.id" class="table-row group">
                <td class="table-cell">
                  <router-link v-if="auth.role !== 'accountant'" :to="`/orders/${order.id}`" class="text-cyan-400 font-bold uppercase hover:underline leading-tight">{{ getMainClient(order) }}</router-link>
                  <span v-else class="text-cyan-400 font-bold uppercase leading-tight">{{ getMainClient(order) }}</span>
                </td>
                <td class="table-cell">
                  <span class="flex items-center gap-2">
                    <img 
                      v-if="getCountryInfo(order.service?.name)" 
                      :src="getCountryInfo(order.service?.name).flag" 
                      :alt="t(`countries.${order.service?.name?.toLowerCase()}`)"
                      class="w-7 h-7 rounded-full object-cover border border-[var(--color-border)] flex-shrink-0"
                    />
                    <div class="flex flex-col items-start justify-center text-left">
                      <span v-if="order.service && order.service.name" class="font-bold uppercase text-[var(--color-text-primary)] leading-tight text-left">
                        {{ t(`countries.${order.service.name.toLowerCase()}`) || order.service.name }}
                      </span>
                      <span v-else class="font-bold uppercase text-[var(--color-text-primary)] leading-tight text-left">{{ t('common.unknown') }}</span>
                      
                      <span v-if="order.selected_sub_services && order.selected_sub_services.length > 0" 
                            class="text-[10px] text-[var(--color-text-secondary)] mt-0.5 truncate max-w-[250px] w-full text-left uppercase tracking-wider font-semibold" 
                            :title="typeof order.selected_sub_services[0] === 'string' ? order.selected_sub_services[0] : `${order.selected_sub_services[0].name} (Qty: ${order.selected_sub_services[0].quantity || 1})`">
                        {{ typeof order.selected_sub_services[0] === 'string' ? order.selected_sub_services[0] : `${order.selected_sub_services[0].name}${order.selected_sub_services[0].quantity > 1 ? ' × ' + order.selected_sub_services[0].quantity : ''}` }}
                      </span>
                    </div>
                  </span>
                </td>
                <td class="table-cell text-sm text-[var(--color-text-secondary)]">
                  <span class="font-semibold text-[var(--color-text-primary)]">{{ order.agent ? order.agent.name : '' }}</span>
                </td>
                <td class="table-cell">
                  <span class="badge text-[10px] px-2 py-1" :class="getProcessingStatusClass(order.processing_status)">
                    {{ formatProcessingStatus(order.processing_status) }}
                  </span>
                </td>
                <td class="table-cell">
                  <span class="badge text-[10px] px-2 py-1 inline-flex items-center gap-1.5" :class="getStatusClass(order.payment_status)">
                    {{ formatStatus(order.payment_status) }}
                    <span v-if="order.payment_status === 'deposit' && order.deposit_amount" class="font-bold">
                      {{ formatCurrency(order.deposit_amount) }}
                    </span>
                    <span v-else-if="order.payment_status === 'paid'" class="font-bold">
                      {{ formatCurrency(order.total_amount) }}
                    </span>
                  </span>
                </td>
                <td class="table-cell text-right">
                  <span class="font-bold uppercase text-[15px] text-[var(--color-text-primary)]">
                    <span v-if="order.payment_status === 'paid'" class="text-emerald-400 badge border border-emerald-500/30 bg-emerald-500/10 px-2 py-0.5 text-[11px] tracking-widest">✓ PAID</span>
                    <span v-else-if="order.payment_status === 'deposit'">
                      {{ formatCurrency(order.total_amount - (order.deposit_amount || 0)) }}
                    </span>
                    <span v-else>{{ formatCurrency(order.total_amount) }}</span>
                  </span>
                </td>
                <td class="table-cell text-right text-sm text-[var(--color-text-secondary)]">{{ formatDate(order.created_at) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <PaginationBar
          :current-page="ordersStore.currentPage"
          :last-page="ordersStore.lastPage"
          :total="ordersStore.total"
          :per-page="ordersStore.perPage"
          @change="onPageChange"
        />
      </div>
    </div>
  </MainLayout>
</template>
